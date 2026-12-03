<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class TtnUplink
{
    /**
     * @param  array<array-key, mixed>|null  $decodedPayload
     * @param  array<array-key, mixed>  $rawPayload
     */
    public function __construct(
        public string $devEui,
        public CarbonImmutable $receivedAt,
        public bool $isUplink,
        public ?int $fPort,
        public ?int $fCnt,
        public ?string $frmPayload,
        public ?array $decodedPayload,
        public ?int $rssi,
        public ?float $snr,
        public array $rawPayload,
    ) {}

    public function hasApplicationData(): bool
    {
        return ($this->frmPayload !== null && $this->frmPayload !== '') || ! empty($this->decodedPayload);
    }
}
