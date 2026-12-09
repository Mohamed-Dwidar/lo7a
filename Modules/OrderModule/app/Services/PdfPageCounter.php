<?php

namespace Modules\OrderModule\app\Services;

use Modules\OrderModule\app\Support\PdfEncryptedException;
use Modules\OrderModule\app\Support\PdfLightParser;
use Modules\OrderModule\app\Support\PdfPageCount;
use Smalot\PdfParser\Config as PdfParserConfig;
use Smalot\PdfParser\Parser as PdfParser;

/**
 * Server side page count of an uploaded PDF, made for shared hosting (no system packages, little memory / time).
 * Tries config('ordermodule.pdf.counters') in order and stops at the first success:
 *  1. pdfinfo (poppler): only when exec() is allowed and the binary exists
 *  2. parser: PdfLightParser (trailer / xref, stream-read, never the whole file)
 *  3. library: smalot/pdfparser, only for files up to library_max_mb and when the memory limit leaves room
 * Encrypted: accepted when it opens without a password (owner / permissions password only, empty user password) and counted
 * normally; refused (ENCRYPTED) only when a password is needed to open it. No "%PDF-" header: refused.
 * All failed: unknown (the caller keeps the browser count).
 */
class PdfPageCounter
{
    const PDFINFO_PATHS = ['/usr/bin/pdfinfo', '/usr/local/bin/pdfinfo', '/opt/homebrew/bin/pdfinfo', '/bin/pdfinfo'];

    // set by viaParser(): null = not checked, true = encrypted but opens without a password, false = not encrypted
    private ?bool $openedEncrypted = null;

    public function count(string $path): PdfPageCount
    {
        if (! $this->hasPdfHeader($path)) {
            return PdfPageCount::rejected(PdfPageCount::BROKEN);
        }
        $this->openedEncrypted = null;

        foreach ((array) config('ordermodule.pdf.counters', ['pdfinfo', 'parser', 'library']) as $method) {
            try {
                $pages = match ($method) {
                    'pdfinfo' => $this->viaPdfinfo($path),
                    'parser' => $this->viaParser($path),
                    'library' => $this->viaLibrary($path),
                    default => null,
                };
            } catch (PdfEncryptedException $e) {
                return PdfPageCount::rejected(PdfPageCount::ENCRYPTED);
            } catch (\Throwable $e) {
                $pages = null;
            }
            if ($pages !== null && $pages >= 1) {
                return PdfPageCount::verified($pages, $method);
            }
        }

        return PdfPageCount::unknown();
    }

    // "%PDF-" in the first 1 KB (some files have a few bytes before it)
    public function hasPdfHeader(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }
        $head = (string) fread($handle, 1024);
        fclose($handle);

        return str_contains($head, '%PDF-');
    }

    public function viaPdfinfo(string $path): ?int
    {
        $binary = $this->pdfinfoBinary();
        if ($binary === null) {
            return null;
        }
        $output = [];
        $code = 0;
        @exec(escapeshellarg($binary) . ' ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $text = implode("\n", $output);

        // "Encrypted: yes" with pages = an owner password only (opens without a password): counted; a user password fails
        if (stripos($text, 'Incorrect password') !== false || ($code !== 0 && preg_match('/password/i', $text))) {
            throw new PdfEncryptedException;
        }

        return preg_match('/^Pages:\s*(\d+)/mi', $text, $match) ? (int) $match[1] : null;
    }

    public function viaParser(string $path): ?int
    {
        $maxStream = (int) (config('ordermodule.pdf.parser_max_stream_mb', 8) * 1048576);

        $parser = new PdfLightParser($maxStream);
        $pages = $parser->pageCount($path);
        $this->openedEncrypted = $parser->encryptedOpen();

        return $pages;
    }

    public function viaLibrary(string $path): ?int
    {
        if (! class_exists(PdfParser::class)) {
            return null;
        }
        $size = (int) @filesize($path);
        if ($size <= 0 || $size > config('ordermodule.pdf.library_max_mb', 30) * 1048576) {
            return null;
        }
        // the library holds the file and its parsed objects in memory: skip it when the limit leaves too little room
        $limit = $this->memoryLimit();
        if ($limit > 0 && memory_get_usage(true) + $size * 10 > $limit) {
            return null;
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit((int) config('ordermodule.pdf.library_time_limit', 20));
        }

        if ($this->openedEncrypted === null) {
            try {
                $this->viaParser($path);   // only to learn about the encryption (a password needed -> PdfEncryptedException)
            } catch (PdfEncryptedException $e) {
                throw $e;
            } catch (\Throwable $e) {
            }
        }

        try {
            $config = new PdfParserConfig;
            $config->setRetainImageContent(false);
            // the library can't decrypt: it reads an encrypted file only when the light parser found it opens without a
            // password (the page tree is not encrypted); else it refuses it ("secured") and the file is refused
            $config->setIgnoreEncryption($this->openedEncrypted === true);
            $document = (new PdfParser([], $config))->parseFile($path);
        } catch (\Throwable $e) {
            if (preg_match('/secured|encrypt|password/i', $e->getMessage())) {
                throw new PdfEncryptedException;
            }

            return null;
        }
        $pages = count($document->getPages());

        return $pages > 0 ? $pages : null;
    }

    // the pdfinfo binary when it can be run here, else null
    public function pdfinfoBinary(): ?string
    {
        if (! $this->execAllowed()) {
            return null;
        }
        $configured = config('ordermodule.pdf.pdfinfo_path');
        $candidates = $configured ? [$configured] : self::PDFINFO_PATHS;
        foreach ($candidates as $candidate) {
            if (@is_file($candidate) && @is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function execAllowed(): bool
    {
        if (! function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return ! in_array('exec', $disabled, true);
    }

    // memory_limit in bytes (-1 / 0 = no limit)
    private function memoryLimit(): int
    {
        $value = trim((string) ini_get('memory_limit'));
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
