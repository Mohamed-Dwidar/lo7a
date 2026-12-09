<?php

namespace Modules\OrderModule\app\Support;

/**
 * The PDF "Standard" security handler (revisions 2–6: RC4 40/128, AES-128, AES-256), pure PHP (openssl for AES only).
 *
 * A PDF may be encrypted with an owner (permissions) password only: the user password is empty and every reader opens it
 * without asking. fromDictionary() tries the empty user password: it works -> the file key (strings / streams can be
 * decrypted, e.g. object streams); it doesn't -> null (the file needs a password to open: refused by the caller).
 */
final class PdfStandardSecurity
{
    const PADDING = "\x28\xBF\x4E\x5E\x4E\x75\x8A\x41\x64\x00\x4E\x56\xFF\xFA\x01\x08\x2E\x2E\x00\xB6\xD0\x68\x3E\x80\x2F\x0C\xA9\xFE\x64\x53\x69\x7A";

    const RC4 = 'rc4';
    const AES128 = 'aes128';
    const AES256 = 'aes256';
    const IDENTITY = 'identity';

    private function __construct(private string $key, private string $streamMethod) {}

    /**
     * $dictionary: the /Encrypt dictionary; $firstId: the first string of the trailer's /ID (raw bytes).
     * null = a password is needed (or an unknown handler / revision: can't be opened without one either).
     */
    public static function fromDictionary(string $dictionary, string $firstId): ?self
    {
        if (! preg_match('#/Filter\s*/Standard\b#', $dictionary)) {
            return null;   // public-key or other handlers: need a certificate / password
        }
        $v = self::int($dictionary, 'V') ?? 0;
        $r = self::int($dictionary, 'R') ?? 0;
        $o = self::string($dictionary, 'O');
        $u = self::string($dictionary, 'U');
        if ($o === null || $u === null) {
            return null;
        }

        if ($r >= 5) {
            $key = self::aes256Key($r, $u, (string) self::string($dictionary, 'UE'));

            return $key === null ? null : new self($key, self::streamMethod($dictionary, $v));
        }
        if ($r < 2 || $r > 4) {
            return null;
        }

        $p = self::int($dictionary, 'P', signed: true) ?? 0;
        $length = $r === 2 ? 5 : intdiv(self::int($dictionary, 'Length') ?? 40, 8);
        if ($length < 5 || $length > 16) {
            return null;
        }
        $encryptMetadata = ! preg_match('#/EncryptMetadata\s+false\b#', $dictionary);

        // Algorithm 2: the file key from the (empty, padded) user password
        $hash = md5(self::PADDING . substr($o, 0, 32) . pack('V', $p & 0xFFFFFFFF) . $firstId
            . ($r >= 4 && ! $encryptMetadata ? "\xFF\xFF\xFF\xFF" : ''), true);
        if ($r >= 3) {
            for ($i = 0; $i < 50; $i++) {
                $hash = md5(substr($hash, 0, $length), true);
            }
        }
        $key = substr($hash, 0, $length);

        // Algorithms 4 / 5: the /U value made from that key must match the file's
        if ($r === 2) {
            $valid = self::rc4($key, self::PADDING) === substr($u, 0, 32);
        } else {
            $check = self::rc4($key, md5(self::PADDING . $firstId, true));
            for ($i = 1; $i <= 19; $i++) {
                $check = self::rc4($key ^ str_repeat(chr($i), $length), $check);
            }
            $valid = substr($check, 0, 16) === substr($u, 0, 16);
        }

        return $valid ? new self($key, self::streamMethod($dictionary, $v)) : null;
    }

    // the decrypted data of a stream or string of object $number / $generation
    public function decrypt(string $data, int $number, int $generation): ?string
    {
        if ($this->streamMethod === self::IDENTITY) {
            return $data;
        }
        if ($this->streamMethod === self::AES256) {
            return self::aesDecrypt('aes-256-cbc', $this->key, $data);
        }

        $aes = $this->streamMethod === self::AES128;
        $objectKey = md5($this->key . substr(pack('V', $number), 0, 3) . substr(pack('V', $generation), 0, 2) . ($aes ? 'sAlT' : ''), true);
        $objectKey = substr($objectKey, 0, min(strlen($this->key) + 5, 16));

        return $aes ? self::aesDecrypt('aes-128-cbc', $objectKey, $data) : self::rc4($objectKey, $data);
    }

    // R5 (Adobe extension level 3) / R6 (PDF 2.0): validate the empty user password, then unwrap /UE into the file key
    private static function aes256Key(int $r, string $u, string $ue): ?string
    {
        if (strlen($u) < 48 || strlen($ue) < 32 || ! function_exists('openssl_encrypt')) {
            return null;
        }
        $validationSalt = substr($u, 32, 8);
        $keySalt = substr($u, 40, 8);

        $hash = $r === 5 ? hash('sha256', $validationSalt, true) : self::hash2b('', $validationSalt);
        if (! hash_equals(substr($u, 0, 32), $hash)) {
            return null;
        }
        $intermediate = $r === 5 ? hash('sha256', $keySalt, true) : self::hash2b('', $keySalt);
        $key = openssl_decrypt(substr($ue, 0, 32), 'aes-256-cbc', $intermediate, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));

        return $key === false ? null : $key;
    }

    // Algorithm 2.B (R6), for the user password (no /U data)
    public static function hash2b(string $password, string $salt): string
    {
        $k = hash('sha256', $password . $salt, true);
        for ($round = 0; ; $round++) {
            $e = openssl_encrypt(str_repeat($password . $k, 64), 'aes-128-cbc', substr($k, 0, 16), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, substr($k, 16, 16));
            // the first 16 bytes as a big number, mod 3 (= the sum of the bytes mod 3, as 256 ≡ 1 mod 3)
            $mod = array_sum(unpack('C16', $e)) % 3;
            $k = hash(['sha256', 'sha384', 'sha512'][$mod], $e, true);
            if ($round >= 63 && ord($e[strlen($e) - 1]) <= $round + 1 - 32) {
                break;
            }
        }

        return substr($k, 0, 32);
    }

    // which cipher streams use: V1/V2 RC4, V4 by its crypt filter (/AESV2 or RC4 /V2, /Identity), V5 AES-256
    private static function streamMethod(string $dictionary, int $v): string
    {
        if ($v >= 5) {
            return preg_match('#/StmF\s*/Identity\b#', $dictionary) ? self::IDENTITY : self::AES256;
        }
        if ($v === 4) {
            if (preg_match('#/StmF\s*/Identity\b#', $dictionary)) {
                return self::IDENTITY;
            }

            return preg_match('#/CFM\s*/AESV2\b#', $dictionary) ? self::AES128 : self::RC4;
        }

        return self::RC4;
    }

    // AES-CBC with the IV in the first 16 bytes and PKCS#5 padding
    private static function aesDecrypt(string $cipher, string $key, string $data): ?string
    {
        if (strlen($data) < 32 || ! function_exists('openssl_decrypt')) {
            return strlen($data) === 16 ? '' : null;
        }
        $plain = openssl_decrypt(substr($data, 16), $cipher, $key, OPENSSL_RAW_DATA, substr($data, 0, 16));

        return $plain === false ? null : $plain;
    }

    // RC4 in PHP (OpenSSL 3 often has it disabled)
    public static function rc4(string $key, string $data): string
    {
        $s = range(0, 255);
        $keyLength = strlen($key);
        for ($i = 0, $j = 0; $i < 256; $i++) {
            $j = ($j + $s[$i] + ord($key[$i % $keyLength])) & 0xFF;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
        }
        $out = '';
        $length = strlen($data);
        for ($n = 0, $i = 0, $j = 0; $n < $length; $n++) {
            $i = ($i + 1) & 0xFF;
            $j = ($j + $s[$i]) & 0xFF;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
            $out .= chr(ord($data[$n]) ^ $s[($s[$i] + $s[$j]) & 0xFF]);
        }

        return $out;
    }

    private static function int(string $dictionary, string $key, bool $signed = false): ?int
    {
        $pattern = $signed ? '#/' . $key . '\s+(-?\d+)#' : '#/' . $key . '\s+(\d+)#';

        return preg_match($pattern, $dictionary, $match) ? (int) $match[1] : null;
    }

    // a string value: "(literal with \escapes)" or "<hex>"; raw bytes
    public static function string(string $dictionary, string $key): ?string
    {
        if (! preg_match('#/' . $key . '\s*([(<])#', $dictionary, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $start = $match[1][1];

        return self::stringAt($dictionary, $start);
    }

    // the string that starts at $start ("(" or "<")
    public static function stringAt(string $text, int $start): ?string
    {
        if (($text[$start] ?? '') === '<') {
            $end = strpos($text, '>', $start);
            if ($end === false) {
                return null;
            }
            $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($text, $start + 1, $end - $start - 1));
            if (strlen($hex) % 2) {
                $hex .= '0';
            }

            return (string) hex2bin($hex);
        }

        $out = '';
        $depth = 0;
        $length = strlen($text);
        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];
            if ($char === '\\') {
                $next = $text[++$i] ?? '';
                if (ctype_digit($next) && $next < '8') {
                    $octal = $next;
                    while (strlen($octal) < 3 && isset($text[$i + 1]) && ctype_digit($text[$i + 1]) && $text[$i + 1] < '8') {
                        $octal .= $text[++$i];
                    }
                    $out .= chr(octdec($octal) & 0xFF);
                    continue;
                }
                if ($next === "\r") {
                    if (($text[$i + 1] ?? '') === "\n") {
                        $i++;
                    }
                    continue;   // a line break after "\" is not part of the string
                }
                $out .= match ($next) {
                    'n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\x0C", "\n" => '',
                    default => $next,
                };
                continue;
            }
            if ($char === '(') {
                if ($depth++ > 0) {
                    $out .= $char;
                }
                continue;
            }
            if ($char === ')') {
                if (--$depth === 0) {
                    return $out;
                }
                $out .= $char;
                continue;
            }
            $out .= $char;
        }

        return null;
    }
}
