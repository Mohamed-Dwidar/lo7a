<?php

namespace Modules\OrderModule\app\Support;

/**
 * The result of PdfPageCounter::count(): a checked count (verified), no count (unknown: the caller uses the browser
 * count, unverified) or a refusal (error: encrypted | broken).
 */
final class PdfPageCount
{
    const ENCRYPTED = 'encrypted';
    const BROKEN = 'broken';

    private function __construct(public readonly ?int $pages, public readonly bool $verified, public readonly ?string $method,
        public readonly ?string $error) {}

    public static function verified(int $pages, string $method): self
    {
        return new self($pages, true, $method, null);
    }

    public static function unknown(): self
    {
        return new self(null, false, null, null);
    }

    public static function rejected(string $error): self
    {
        return new self(null, false, null, $error);
    }
}
