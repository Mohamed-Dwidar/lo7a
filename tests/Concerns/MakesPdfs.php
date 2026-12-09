<?php

namespace Tests\Concerns;

use Modules\OrderModule\app\Support\PdfStandardSecurity;

/**
 * Small valid PDFs built by hand, to test the page counters (classic xref table, or xref stream + object stream).
 * $encrypted (standard security handler, the file key derived as a real writer does):
 *  'owner'        RC4 128-bit (R3), empty user password: opens without a password
 *  'user'         RC4 128-bit (R3), user password "secret": needs a password
 *  'owner-aes128' AES-128 (V4 R4), empty user password; with $xrefStream the object stream is encrypted
 *  'owner-aes256' AES-256 (V5 R6), empty user password; with $xrefStream the object stream is encrypted
 *  'user-aes256'  AES-256 (V5 R6), user password "secret"
 */
trait MakesPdfs
{
    // a PDF with $pages pages; $xrefStream: PDF 1.5 cross-reference stream, catalog + page tree inside a compressed object stream
    protected function pdfContent(int $pages, bool $xrefStream = false, ?string $encrypted = null): string
    {
        return $xrefStream ? $this->pdfWithXrefStream($pages, $encrypted) : $this->pdfClassic($pages, $encrypted);
    }

    /**
     * [encrypt dictionary, first /ID bytes, object stream encryptor fn(data, number, generation)]
     */
    private function pdfEncryption(string $mode): array
    {
        $id = random_bytes(16);
        $password = str_starts_with($mode, 'user') ? 'secret' : '';
        $hex = fn (string $bytes) => '<' . bin2hex($bytes) . '>';

        if (str_ends_with($mode, 'aes256')) {
            $fileKey = random_bytes(32);
            $validationSalt = random_bytes(8);
            $keySalt = random_bytes(8);
            $u = PdfStandardSecurity::hash2b($password, $validationSalt) . $validationSalt . $keySalt;
            $ue = openssl_encrypt($fileKey, 'aes-256-cbc', PdfStandardSecurity::hash2b($password, $keySalt), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));
            $dictionary = '<< /Filter /Standard /V 5 /R 6 /Length 256 /CF << /StdCF << /CFM /AESV3 /AuthEvent /DocOpen /Length 32 >> >> /StmF /StdCF /StrF /StdCF'
                . ' /O ' . $hex(random_bytes(48)) . ' /U ' . $hex($u) . ' /OE ' . $hex(random_bytes(32)) . ' /UE ' . $hex($ue)
                . ' /Perms ' . $hex(random_bytes(16)) . ' /P -1028 >>';
            $encrypt = function (string $data) use ($fileKey) {
                $iv = random_bytes(16);

                return $iv . openssl_encrypt($data, 'aes-256-cbc', $fileKey, OPENSSL_RAW_DATA, $iv);
            };

            return [$dictionary, $id, $encrypt];
        }

        $aes = $mode === 'owner-aes128';
        $r = $aes ? 4 : 3;
        $length = 16;
        $p = -1028;
        $o = random_bytes(32);
        $padded = substr($password . PdfStandardSecurity::PADDING, 0, 32);
        $hash = md5($padded . $o . pack('V', $p & 0xFFFFFFFF) . $id, true);
        for ($i = 0; $i < 50; $i++) {
            $hash = md5(substr($hash, 0, $length), true);
        }
        $key = substr($hash, 0, $length);
        $check = PdfStandardSecurity::rc4($key, md5(PdfStandardSecurity::PADDING . $id, true));
        for ($i = 1; $i <= 19; $i++) {
            $check = PdfStandardSecurity::rc4($key ^ str_repeat(chr($i), $length), $check);
        }
        $u = $check . random_bytes(16);

        $dictionary = $aes
            ? '<< /Filter /Standard /V 4 /R 4 /Length 128 /CF << /StdCF << /CFM /AESV2 /AuthEvent /DocOpen /Length 16 >> >> /StmF /StdCF /StrF /StdCF'
            : '<< /Filter /Standard /V 2 /R 3 /Length 128';
        // /O as a literal string with escapes (as many writers do), /U as hex
        $literal = '(' . addcslashes($o, "\\()") . ')';
        $dictionary .= ' /O ' . $literal . ' /U ' . $hex($u) . ' /P ' . $p . ' >>';

        $encrypt = function (string $data, int $number, int $generation) use ($key, $aes) {
            $objectKey = substr(md5($key . substr(pack('V', $number), 0, 3) . substr(pack('V', $generation), 0, 2) . ($aes ? 'sAlT' : ''), true), 0, 16);
            if (! $aes) {
                return PdfStandardSecurity::rc4($objectKey, $data);
            }
            $iv = random_bytes(16);

            return $iv . openssl_encrypt($data, 'aes-128-cbc', $objectKey, OPENSSL_RAW_DATA, $iv);
        };

        return [$dictionary, $id, $encrypt];
    }

    // a temp file with that content (deleted at the end of the test run)
    protected function pdfFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lo7a-pdf-') . '.pdf';
        file_put_contents($path, $content);
        register_shutdown_function(fn () => @unlink($path));

        return $path;
    }

    private function pdfClassic(int $pages, ?string $encrypted): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $kids = [];
        for ($i = 0; $i < $pages; $i++) {
            $kids[] = (3 + $i) . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pages . ' >>';
        for ($i = 0; $i < $pages; $i++) {
            $objects[3 + $i] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>';
        }
        $id = '';
        if ($encrypted) {
            [$objects[], $id] = $this->pdfEncryption($encrypted);
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $encrypt = $encrypted ? ' /Encrypt ' . count($objects) . ' 0 R /ID [<' . bin2hex($id) . '> <' . bin2hex($id) . '>]' : '';
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R{$encrypt} >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }

    private function pdfWithXrefStream(int $pages, ?string $encrypted = null): string
    {
        [$encryptDictionary, $id, $encryptor] = $encrypted ? $this->pdfEncryption($encrypted) : [null, '', null];

        // objects 1 (catalog) and 2 (pages) live in object stream 3; page objects 4.. are plain objects
        $inStream = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $kids = [];
        for ($i = 0; $i < $pages; $i++) {
            $kids[] = (4 + $i) . ' 0 R';
        }
        $inStream[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pages . ' >>';

        $header = '';
        $body = '';
        foreach ($inStream as $number => $object) {
            $header .= $number . ' ' . strlen($body) . ' ';
            $body .= $object . "\n";
        }
        $objStm = gzcompress($header . $body);
        if ($encryptor) {
            $objStm = $encryptor($objStm, 3, 0);
        }

        $pdf = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        $offsets[3] = strlen($pdf);
        $pdf .= "3 0 obj\n<< /Type /ObjStm /N 2 /First " . strlen($header) . ' /Filter /FlateDecode /Length ' . strlen($objStm) . " >>\nstream\n{$objStm}\nendstream\nendobj\n";
        for ($i = 0; $i < $pages; $i++) {
            $offsets[4 + $i] = strlen($pdf);
            $pdf .= (4 + $i) . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>\nendobj\n";
        }
        $xrefNumber = 4 + $pages;
        $encryptRef = '';
        if ($encryptDictionary) {
            // the encryption dictionary is a plain object (never encrypted) right before the xref stream
            $offsets[$xrefNumber] = strlen($pdf);
            $pdf .= "{$xrefNumber} 0 obj\n{$encryptDictionary}\nendobj\n";
            $encryptRef = " /Encrypt {$xrefNumber} 0 R /ID [<" . bin2hex($id) . '> <' . bin2hex($id) . '>]';
            $xrefNumber++;
        }
        $offsets[$xrefNumber] = strlen($pdf);

        // rows: type (1 byte), field 2 (4 bytes), field 3 (2 bytes), with the PNG "Up" predictor (12, Columns 7)
        $rows = [pack('CNn', 0, 0, 65535), pack('CNn', 2, 3, 0), pack('CNn', 2, 3, 1)];
        for ($n = 3; $n <= $xrefNumber; $n++) {
            $rows[] = pack('CNn', 1, $offsets[$n], 0);
        }
        $previous = str_repeat("\0", 7);
        $raw = '';
        foreach ($rows as $row) {
            $filtered = '';
            for ($c = 0; $c < 7; $c++) {
                $filtered .= chr((ord($row[$c]) - ord($previous[$c])) & 0xFF);
            }
            $raw .= "\x02" . $filtered;
            $previous = $row;
        }
        $xrefData = gzcompress($raw);
        $size = $xrefNumber + 1;
        $pdf .= "{$xrefNumber} 0 obj\n<< /Type /XRef /Size {$size} /W [1 4 2] /Root 1 0 R{$encryptRef} /Filter /FlateDecode /DecodeParms << /Columns 7 /Predictor 12 >> /Length "
            . strlen($xrefData) . " >>\nstream\n{$xrefData}\nendstream\nendobj\nstartxref\n{$offsets[$xrefNumber]}\n%%EOF\n";

        return $pdf;
    }
}
