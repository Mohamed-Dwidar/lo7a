<?php

namespace Modules\OrderModule\app\Support;

use RuntimeException;

/**
 * Reads the page count of a PDF without loading the whole file: startxref -> xref table(s) or xref stream(s)
 * (following /Prev and /XRefStm) -> trailer /Root -> catalog /Pages -> /Count. Objects inside object streams (PDF 1.5+)
 * are found too. Only small parts of the file are read (fseek + fread); one decompressed stream is capped at $maxStreamBytes.
 *
 * pageCount(): the count, or null when the structure can't be read this way (the caller tries another way).
 * Encrypted files (/Encrypt in the trailer): opened with the empty user password (PdfStandardSecurity), e.g. a file with only
 * an owner / permissions password, and read normally (object streams are decrypted); encryptedOpen() is then true.
 * Throws PdfEncryptedException when a password is needed to open the file.
 */
class PdfLightParser
{
    private $handle;

    private int $size = 0;

    // object number => ['type' => 1, 'offset' => int] | ['type' => 2, 'stream' => int, 'index' => int]
    private array $xref = [];

    private array $objectStreams = [];

    private ?PdfStandardSecurity $security = null;

    private bool $encryptedOpen = false;

    public function __construct(private int $maxStreamBytes = 8388608) {}

    public function pageCount(string $path): ?int
    {
        $this->handle = @fopen($path, 'rb');
        if (! $this->handle) {
            return null;
        }
        $this->xref = [];
        $this->objectStreams = [];
        $this->security = null;
        $this->encryptedOpen = false;

        try {
            $this->size = (int) filesize($path);
            $startxref = $this->findStartxref();
            if ($startxref === null) {
                return null;
            }

            $trailer = $this->loadXrefChain($startxref);
            if ($trailer === null) {
                return null;
            }
            if (preg_match('#/Encrypt\b#', $trailer)) {
                $this->openEncryption($trailer);
            }

            $root = $this->ref($trailer, 'Root');
            $catalog = $root ? $this->object($root) : null;
            $pagesRef = $catalog ? $this->ref($catalog, 'Pages') : null;
            $pages = $pagesRef ? $this->object($pagesRef) : null;
            if ($pages === null) {
                return null;
            }

            $count = $this->integer($pages, 'Count');

            return $count !== null && $count > 0 ? $count : null;
        } catch (PdfEncryptedException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return null;
        } finally {
            fclose($this->handle);
        }
    }

    // the last pageCount() read an encrypted file that opens without a password
    public function encryptedOpen(): bool
    {
        return $this->encryptedOpen;
    }

    // tries the empty user password; a password is needed (or the handler is unknown) -> PdfEncryptedException
    private function openEncryption(string $trailer): void
    {
        $dictionary = null;
        if (preg_match('#/Encrypt\s*<<#', $trailer, $match, PREG_OFFSET_CAPTURE)) {
            $dictionary = $this->balancedDictionary($trailer, strpos($trailer, '<<', $match[0][1]));
        } elseif ($ref = $this->ref($trailer, 'Encrypt')) {
            $dictionary = $this->object($ref);
        }
        $firstId = '';
        if (preg_match('#/ID\s*\[\s*([(<])#', $trailer, $match, PREG_OFFSET_CAPTURE)) {
            $firstId = (string) PdfStandardSecurity::stringAt($trailer, $match[1][1]);
        }

        $this->security = $dictionary ? PdfStandardSecurity::fromDictionary($dictionary, $firstId) : null;
        if ($this->security === null) {
            throw new PdfEncryptedException;
        }
        $this->encryptedOpen = true;
    }

    // the byte offset written after the last "startxref"
    private function findStartxref(): ?int
    {
        $length = min($this->size, 4096);
        $tail = $this->read($this->size - $length, $length);
        $position = strrpos($tail, 'startxref');
        if ($position === false || ! preg_match('/startxref\s+(\d+)/', substr($tail, $position), $match)) {
            return null;
        }
        $offset = (int) $match[1];

        return $offset > 0 && $offset < $this->size ? $offset : null;
    }

    // reads every xref section from the newest one (newer entries win); returns the newest trailer dictionary
    private function loadXrefChain(int $offset): ?string
    {
        $newest = null;
        $seen = [];
        $queue = [$offset];

        while ($queue && count($seen) < 100) {
            $offset = array_shift($queue);
            if (isset($seen[$offset]) || $offset <= 0 || $offset >= $this->size) {
                continue;
            }
            $seen[$offset] = true;

            $head = ltrim($this->read($offset, 32));
            $trailer = str_starts_with($head, 'xref') ? $this->readXrefTable($offset) : $this->readXrefStream($offset);
            if ($trailer === null) {
                return $newest;   // keep what was read so far
            }
            $newest ??= $trailer;

            // a hybrid file: the table's trailer points to an xref stream as well
            if (preg_match('#/XRefStm\s+(\d+)#', $trailer, $match)) {
                array_unshift($queue, (int) $match[1]);
            }
            if (preg_match('#/Prev\s+(\d+)#', $trailer, $match)) {
                $queue[] = (int) $match[1];
            }
        }

        return $newest;
    }

    // a classic "xref" table; returns its trailer dictionary
    private function readXrefTable(int $offset): ?string
    {
        fseek($this->handle, $offset);
        $start = 0;
        $lines = 0;
        while ($lines++ < 5000000) {
            $lineStart = ftell($this->handle);
            if (($line = fgets($this->handle, 512)) === false) {
                break;
            }
            $line = trim($line);
            if ($line === '' || $line === 'xref') {
                continue;
            }
            if (str_starts_with($line, 'trailer')) {
                return $this->dictionaryAt($lineStart);
            }
            if (preg_match('/^(\d+)\s+(\d+)$/', $line, $match)) {
                $start = (int) $match[1];
                continue;
            }
            if (preg_match('/^(\d{1,10})\s+(\d{1,5})\s+([nf])/', $line, $match)) {
                if ($match[3] === 'n' && ! isset($this->xref[$start])) {
                    $this->xref[$start] = ['type' => 1, 'offset' => (int) $match[1]];
                }
                $start++;
                continue;
            }

            return null;   // not an xref table after all
        }

        return null;
    }

    // a cross-reference stream object (PDF 1.5+); returns its dictionary (it is the trailer too)
    private function readXrefStream(int $offset): ?string
    {
        [$dictionary, $data] = $this->streamAt($offset) ?? [null, null];
        if ($dictionary === null || ! preg_match('#/Type\s*/XRef\b#', $dictionary)) {
            return null;
        }
        if (! preg_match('#/W\s*\[\s*(\d+)\s+(\d+)\s+(\d+)\s*\]#', $dictionary, $match)) {
            return null;
        }
        $widths = [(int) $match[1], (int) $match[2], (int) $match[3]];
        $rowLength = array_sum($widths);
        if ($rowLength === 0) {
            return null;
        }

        $sections = [];
        if (preg_match('#/Index\s*\[([\d\s]+)\]#', $dictionary, $match)) {
            $numbers = array_map('intval', preg_split('/\s+/', trim($match[1])));
            for ($i = 0; $i + 1 < count($numbers); $i += 2) {
                $sections[] = [$numbers[$i], $numbers[$i + 1]];
            }
        } else {
            $sections[] = [0, (int) $this->integer($dictionary, 'Size')];
        }

        $position = 0;
        foreach ($sections as [$first, $count]) {
            for ($n = 0; $n < $count; $n++, $position += $rowLength) {
                if ($position + $rowLength > strlen($data)) {
                    break 2;
                }
                $fields = [];
                $cursor = $position;
                foreach ($widths as $width) {
                    $value = 0;
                    for ($b = 0; $b < $width; $b++) {
                        $value = ($value << 8) | ord($data[$cursor++]);
                    }
                    $fields[] = $value;
                }
                $type = $widths[0] === 0 ? 1 : $fields[0];   // a missing type field means type 1
                $number = $first + $n;
                if (isset($this->xref[$number])) {
                    continue;
                }
                if ($type === 1) {
                    $this->xref[$number] = ['type' => 1, 'offset' => $fields[1]];
                } elseif ($type === 2) {
                    $this->xref[$number] = ['type' => 2, 'stream' => $fields[1], 'index' => $fields[2]];
                }
            }
        }

        return $dictionary;
    }

    // the body of an object (its dictionary or value, without "N G obj" / "endobj"), or null
    private function object(int $number): ?string
    {
        $entry = $this->xref[$number] ?? null;
        if ($entry === null) {
            return null;
        }
        if ($entry['type'] === 2) {
            return $this->objectFromStream($entry['stream'], $entry['index'], $number);
        }

        $chunk = '';
        foreach ([8192, 65536, 262144] as $length) {
            $chunk = $this->read($entry['offset'], $length);
            if (preg_match('/endobj|\bstream\s/', $chunk)) {
                break;
            }
        }
        if (! preg_match('/^\s*' . $number . '\s+\d+\s+obj\b(.*?)(?:endobj|\bstream\s)/s', $chunk, $match)) {
            return null;
        }

        return trim($match[1]);
    }

    // an object stored in an object stream (/Type /ObjStm)
    private function objectFromStream(int $streamNumber, int $index, int $number): ?string
    {
        if (! array_key_exists($streamNumber, $this->objectStreams)) {
            $entry = $this->xref[$streamNumber] ?? null;
            // object streams are encrypted like any stream (xref streams never are)
            $this->objectStreams[$streamNumber] = $entry && $entry['type'] === 1 ? $this->streamAt($entry['offset'], decrypt: true) : null;
        }
        [$dictionary, $data] = $this->objectStreams[$streamNumber] ?? [null, null];
        if ($dictionary === null) {
            return null;
        }
        $count = (int) $this->integer($dictionary, 'N');
        $first = (int) $this->integer($dictionary, 'First');
        $numbers = preg_split('/\s+/', trim(substr($data, 0, $first)));
        if (count($numbers) < $count * 2 || $index >= $count) {
            return null;
        }
        if ((int) $numbers[$index * 2] !== $number) {
            return null;
        }
        $start = $first + (int) $numbers[$index * 2 + 1];
        $end = $index + 1 < $count ? $first + (int) $numbers[($index + 1) * 2 + 1] : strlen($data);

        return trim(substr($data, $start, $end - $start));
    }

    // [dictionary, decoded data] of the stream object at $offset, or null; $decrypt: with the file key of an encrypted file
    private function streamAt(int $offset, bool $decrypt = false): ?array
    {
        $head = $this->read($offset, 4096);
        if (! preg_match('/^\s*(\d+)\s+(\d+)\s+obj\s*(<<.*?>>)\s*stream(\r\n|\n|\r)/s', $head, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $dictionary = $match[3][0];
        $dataStart = $offset + $match[0][1] + strlen($match[0][0]);

        $length = $this->integer($dictionary, 'Length');
        if ($length === null && ($lengthRef = $this->ref($dictionary, 'Length'))) {
            $value = $this->object($lengthRef);
            $length = $value !== null && ctype_digit($value) ? (int) $value : null;
        }
        if ($length === null || $length <= 0 || $length > $this->maxStreamBytes || $dataStart + $length > $this->size) {
            return null;
        }

        $data = $this->read($dataStart, $length);
        if ($decrypt && $this->security !== null) {
            $data = $this->security->decrypt($data, (int) $match[1][0], (int) $match[2][0]);
            if ($data === null) {
                return null;
            }
        }
        $data = $this->decode($data, $dictionary);

        return $data === null ? null : [$dictionary, $data];
    }

    // FlateDecode (+ PNG predictors) or no filter; anything else: null
    private function decode(string $data, string $dictionary): ?string
    {
        if (preg_match('#/Filter\s*\[?\s*/(\w+)#', $dictionary, $match)) {
            if ($match[1] !== 'FlateDecode') {
                return null;
            }
            $decoded = @gzuncompress($data, $this->maxStreamBytes);
            if ($decoded === false) {
                $decoded = @gzinflate(substr($data, 2), $this->maxStreamBytes);
            }
            if ($decoded === false) {
                return null;
            }
            $data = $decoded;
        }

        $predictor = $this->integer($dictionary, 'Predictor') ?? 1;
        if ($predictor >= 10) {
            $columns = $this->integer($dictionary, 'Columns') ?? 1;

            return $this->unpredictPng($data, $columns);
        }

        return $predictor <= 1 ? $data : null;
    }

    // removes the PNG row filters (each row: 1 filter byte + $columns bytes)
    private function unpredictPng(string $data, int $columns): ?string
    {
        $out = '';
        $previous = array_fill(0, $columns, 0);
        $rowLength = $columns + 1;
        for ($i = 0; $i + $rowLength <= strlen($data); $i += $rowLength) {
            $filter = ord($data[$i]);
            $row = [];
            for ($c = 0; $c < $columns; $c++) {
                $raw = ord($data[$i + 1 + $c]);
                $left = $c > 0 ? $row[$c - 1] : 0;
                $up = $previous[$c];
                $upLeft = $c > 0 ? $previous[$c - 1] : 0;
                $value = match ($filter) {
                    0 => $raw,
                    1 => $raw + $left,
                    2 => $raw + $up,
                    3 => $raw + intdiv($left + $up, 2),
                    4 => $raw + $this->paeth($left, $up, $upLeft),
                    default => throw new RuntimeException('Unknown PNG filter'),
                };
                $row[$c] = $value & 0xFF;
            }
            $out .= pack('C*', ...$row);
            $previous = $row;
        }

        return $out;
    }

    private function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        return $pa <= $pb && $pa <= $pc ? $a : ($pb <= $pc ? $b : $c);
    }

    // the "<< ... >>" dictionary that starts at / after $offset (nested dictionaries kept)
    private function dictionaryAt(int $offset): ?string
    {
        $chunk = $this->read($offset, 16384);
        $start = strpos($chunk, '<<');

        return $start === false ? null : $this->balancedDictionary($chunk, $start);
    }

    // the "<< ... >>" of $chunk that starts at $start, with its nested dictionaries
    private function balancedDictionary(string $chunk, int $start): ?string
    {
        $depth = 0;
        $length = strlen($chunk);
        for ($i = $start; $i < $length - 1; $i++) {
            $pair = $chunk[$i] . $chunk[$i + 1];
            if ($chunk[$i] === '(') {
                // a literal string (binary bytes in /O /U of an encryption dictionary): skip it, nested () and \ escapes included
                for ($nest = 0; $i < $length; $i++) {
                    if ($chunk[$i] === '\\') {
                        $i++;
                    } elseif ($chunk[$i] === '(') {
                        $nest++;
                    } elseif ($chunk[$i] === ')' && --$nest === 0) {
                        break;
                    }
                }
                continue;
            }
            if ($chunk[$i] === '<' && $chunk[$i + 1] !== '<') {
                // a hex string: its ">" must not be read as the start of ">>"
                $end = strpos($chunk, '>', $i);
                if ($end === false) {
                    return null;
                }
                $i = $end;
                continue;
            }
            if ($pair === '<<') {
                $depth++;
                $i++;
            } elseif ($pair === '>>') {
                $depth--;
                $i++;
                if ($depth === 0) {
                    return substr($chunk, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    // "/Key 12 0 R" -> 12
    private function ref(string $dictionary, string $key): ?int
    {
        return preg_match('#/' . $key . '\s+(\d+)\s+\d+\s+R\b#', $dictionary, $match) ? (int) $match[1] : null;
    }

    // "/Key 12" (a direct integer, not a reference) -> 12; "/Count 5 0 R" is resolved
    private function integer(string $dictionary, string $key): ?int
    {
        if (preg_match('#/' . $key . '\s+(\d+)\s+(\d+)\s+R\b#', $dictionary, $match)) {
            if ($key === 'Count' || $key === 'Length') {
                $value = $this->object((int) $match[1]);

                return $value !== null && ctype_digit($value) ? (int) $value : null;
            }

            return null;
        }

        return preg_match('#/' . $key . '\s+(\d+)#', $dictionary, $match) ? (int) $match[1] : null;
    }

    private function read(int $offset, int $length): string
    {
        if ($offset < 0 || $length <= 0) {
            return '';
        }
        fseek($this->handle, $offset);

        return (string) fread($this->handle, $length);
    }
}
