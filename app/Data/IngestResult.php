<?php

declare(strict_types=1);

namespace App\Data;

final readonly class IngestResult
{
    private function __construct(
        public string $status,
        public ?int $readingId = null,
        public ?string $reason = null,
    ) {}

    public static function stored(int $readingId): self
    {
        return new self('stored', $readingId);
    }

    public static function duplicate(int $readingId): self
    {
        return new self('duplicate', $readingId, 'This uplink was already stored.');
    }

    public static function ignored(string $reason): self
    {
        return new self('ignored', reason: $reason);
    }
}
