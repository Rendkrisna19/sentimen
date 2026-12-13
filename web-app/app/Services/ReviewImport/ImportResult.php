<?php

namespace App\Services\ReviewImport;

final class ImportResult
{
    public function __construct(
        public readonly int $read,
        public readonly int $inserted,
        public readonly int $duplicates,
        public readonly int $invalid,
        public readonly float $seconds,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
