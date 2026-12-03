<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\TtnUplink;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A TTN v3 webhook message. TTN omits fields that are empty, zero or false,
 * so almost everything below is optional.
 */
class TtnUplinkRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'end_device_ids.dev_eui' => ['required', 'string', 'regex:/^[0-9A-Fa-f]{16}$/'],
            'received_at' => ['nullable', 'date'],
            'uplink_message' => ['nullable', 'array'],
            'uplink_message.received_at' => ['nullable', 'date'],
            'uplink_message.f_port' => ['nullable', 'integer', 'between:0,255'],
            'uplink_message.f_cnt' => ['nullable', 'integer', 'between:0,2147483647'],
            'uplink_message.frm_payload' => ['nullable', 'string', 'max:1024'],
            'uplink_message.decoded_payload' => ['nullable', 'array'],
            'uplink_message.rx_metadata' => ['nullable', 'array'],
            'uplink_message.rx_metadata.0.rssi' => ['nullable', 'numeric', 'between:-1000,1000'],
            'uplink_message.rx_metadata.0.snr' => ['nullable', 'numeric', 'between:-999,999'],
        ];
    }

    public function toUplink(): TtnUplink
    {
        // Read the body itself: global input trimming must not alter the stored payload.
        $payload = (array) json_decode($this->getContent(), true);
        $rssi = data_get($payload, 'uplink_message.rx_metadata.0.rssi');
        $snr = data_get($payload, 'uplink_message.rx_metadata.0.snr');
        $fPort = data_get($payload, 'uplink_message.f_port');
        $fCnt = data_get($payload, 'uplink_message.f_cnt');
        $receivedAt = $this->validated('received_at') ?? $this->validated('uplink_message.received_at');

        return new TtnUplink(
            devEui: strtoupper($this->string('end_device_ids.dev_eui')->toString()),
            receivedAt: $receivedAt === null ? CarbonImmutable::now() : CarbonImmutable::parse($receivedAt)->utc(),
            isUplink: is_array(data_get($payload, 'uplink_message')),
            fPort: $fPort === null ? null : (int) $fPort,
            fCnt: $fCnt === null ? null : (int) $fCnt,
            frmPayload: data_get($payload, 'uplink_message.frm_payload'),
            decodedPayload: data_get($payload, 'uplink_message.decoded_payload'),
            rssi: $rssi === null ? null : (int) $rssi,
            snr: $snr === null ? null : (float) $snr,
            rawPayload: $payload,
        );
    }
}
