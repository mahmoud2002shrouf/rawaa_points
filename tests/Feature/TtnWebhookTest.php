<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\VerifyTtnSecret;
use App\Models\Sensor;
use App\Models\SensorReading;
use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class TtnWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-webhook-secret';

    private const DEV_EUI = 'A840416FB662ED49';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.ttn.webhook_secret', self::SECRET);
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('badCredentials')]
    public function test_it_rejects_missing_or_wrong_credentials(array $headers): void
    {
        $this->postJson('/api/lorawan/webhook', $this->uplink(), $headers)->assertUnauthorized();

        $this->assertDatabaseCount('sensors', 0);
        $this->assertDatabaseCount('sensor_readings', 0);
        $log = WebhookLog::sole();
        $this->assertSame(401, $log->status_code);
        $this->assertSame([], $log->payload);
        $this->assertNull($log->dev_eui);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function badCredentials(): array
    {
        return [
            'none' => [[]],
            'wrong header' => [['X-TTN-Secret' => 'nope']],
            'wrong bearer' => [['Authorization' => 'Bearer nope']],
        ];
    }

    public function test_it_rejects_everything_when_no_secret_is_configured(): void
    {
        config()->set('services.ttn.webhook_secret', null);

        $this->postJson('/api/lorawan/webhook', $this->uplink(), ['X-TTN-Secret' => ''])->assertUnauthorized();
    }

    public function test_repeated_auth_failures_are_throttled_without_blocking_ttn(): void
    {
        for ($i = 0; $i < VerifyTtnSecret::MAX_FAILURES_PER_MINUTE; $i++) {
            $this->postJson('/api/lorawan/webhook', [])->assertUnauthorized();
        }

        $this->postJson('/api/lorawan/webhook', [])->assertTooManyRequests();
        $this->assertDatabaseCount('webhook_logs', VerifyTtnSecret::MAX_FAILURES_PER_MINUTE);
        $this->deliver($this->uplink())->assertOk();
    }

    public function test_it_accepts_a_bearer_token(): void
    {
        $this->postJson('/api/lorawan/webhook', $this->uplink(), ['Authorization' => 'Bearer '.self::SECRET])->assertOk();
    }

    public function test_a_real_raw_uplink_provisions_the_sensor_and_is_stored(): void
    {
        $this->deliver($this->uplink())->assertOk()->assertJson(['status' => 'stored']);

        $sensor = Sensor::sole();
        $this->assertSame(self::DEV_EUI, $sensor->dev_eui);
        $this->assertSame('Auto: '.self::DEV_EUI, $sensor->name);
        $this->assertSame('active', $sensor->status->value);
        $this->assertSame(1888, $sensor->last_distance_mm);
        $this->assertSame('3.36', $sensor->last_battery_v);
        $this->assertSame(-89, $sensor->last_rssi);
        $this->assertSame('13.80', $sensor->last_snr);
        $this->assertSame('2026-12-03 14:15:43', $sensor->last_seen_at?->format('Y-m-d H:i:s'));

        $reading = SensorReading::sole();
        $this->assertSame(1888, $reading->distance_mm);
        $this->assertNull($reading->temperature_c);
        $this->assertNull($reading->fill_percentage);
        $this->assertNull($reading->decoded_payload);
        $this->assertSame(3, $reading->f_cnt);
        $this->assertSame('574254', $reading->received_at->format('u'));
        $this->assertSame('DSIHYAAMzAE=', data_get($reading->raw_payload, 'uplink_message.frm_payload'));

        $log = WebhookLog::sole();
        $this->assertSame([200, self::DEV_EUI, null], [$log->status_code, $log->dev_eui, $log->error_message]);
    }

    public function test_a_decoded_payload_updates_a_known_sensor_and_its_fill_level(): void
    {
        $sensor = Sensor::factory()->neverSeen()->create(['dev_eui' => self::DEV_EUI, 'name' => 'Farm', 'tank_height_mm' => 3000]);
        $uplink = $this->uplink(['decoded_payload' => ['BatV' => 3.45, 'Distance' => 1200, 'TempC_DS18B20' => '22.40'], 'frm_payload' => null]);
        $uplink['end_device_ids']['dev_eui'] = strtolower(self::DEV_EUI);

        $this->deliver($uplink)->assertOk();

        $this->assertDatabaseCount('sensors', 1);
        $this->assertSame('Farm', $sensor->refresh()->name);
        $reading = SensorReading::sole();
        $this->assertSame(['60.00', '3.45', '22.40'], [$reading->fill_percentage, $reading->battery_v, $reading->temperature_c]);
        $this->assertSame(1200, data_get($reading->decoded_payload, 'Distance'));
    }

    public function test_a_redelivered_uplink_is_stored_once(): void
    {
        $this->deliver($this->uplink())->assertOk();
        $this->deliver($this->uplink())->assertOk()->assertJson(['status' => 'duplicate']);

        $this->assertDatabaseCount('sensor_readings', 1);
        $this->assertDatabaseCount('webhook_logs', 2);
    }

    public function test_an_older_uplink_is_kept_without_overwriting_the_latest_state(): void
    {
        $this->deliver($this->uplink())->assertOk();
        $this->deliver($this->uplink(['decoded_payload' => ['Distance' => 900]], '2026-12-03T13:00:00Z'))->assertOk();

        $this->assertDatabaseCount('sensor_readings', 2);
        $this->assertSame(1888, Sensor::sole()->last_distance_mm);
    }

    public function test_device_status_and_non_uplink_messages_are_logged_but_not_stored(): void
    {
        $this->deliver($this->uplink(['f_port' => 5]))->assertOk()->assertJson(['status' => 'ignored']);
        $this->deliver(['end_device_ids' => ['dev_eui' => self::DEV_EUI], 'join_accept' => ['session_key_id' => 'x']])
            ->assertOk()->assertJson(['status' => 'ignored']);

        $this->assertDatabaseCount('sensor_readings', 0);
        $this->assertSame(2, WebhookLog::query()->whereNotNull('error_message')->count());
    }

    public function test_an_undecodable_frame_is_rejected_and_logged_with_the_reason(): void
    {
        $this->deliver($this->uplink(['frm_payload' => 'AAA=']))->assertUnprocessable();

        $this->assertDatabaseCount('sensor_readings', 0);
        $log = WebhookLog::sole();
        $this->assertSame(422, $log->status_code);
        $this->assertStringContainsString('frm_payload', (string) $log->error_message);
    }

    public function test_an_invalid_dev_eui_is_rejected_as_json_even_without_an_accept_header(): void
    {
        $this->call('POST', '/api/lorawan/webhook', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_TTN_SECRET' => self::SECRET,
        ], content: '{"end_device_ids":{"dev_eui":"xyz"}}')->assertUnprocessable()->assertJsonValidationErrors('end_device_ids.dev_eui');

        $this->assertDatabaseCount('sensors', 0);
        $this->assertSame(422, WebhookLog::sole()->status_code);
    }

    public function test_a_malformed_body_is_logged_verbatim(): void
    {
        $this->call('POST', '/api/lorawan/webhook', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_TTN_SECRET' => self::SECRET,
        ], content: '{broken')->assertUnprocessable();

        $this->assertSame(['_raw' => '{broken'], WebhookLog::sole()->payload);
    }

    public function test_an_unexpected_failure_returns_500_rolls_back_and_is_logged(): void
    {
        // The reading insert fails inside the transaction, after the sensor was provisioned.
        SensorReading::creating(fn () => throw new RuntimeException('disk on fire'));

        $this->deliver($this->uplink())->assertInternalServerError();

        $this->assertDatabaseCount('sensors', 0);
        $log = WebhookLog::sole();
        $this->assertSame([500, 'disk on fire'], [$log->status_code, $log->error_message]);
    }

    public function test_old_webhook_logs_are_pruned(): void
    {
        WebhookLog::factory()->create(['created_at' => now()->subDays(31)]);
        $recent = WebhookLog::factory()->create();

        $this->artisan('model:prune', ['--model' => [WebhookLog::class]])->assertSuccessful();

        $this->assertSame([$recent->id], WebhookLog::query()->pluck('id')->all());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    private function deliver(array $payload): TestResponse
    {
        return $this->postJson('/api/lorawan/webhook', $payload, ['X-TTN-Secret' => self::SECRET]);
    }

    /**
     * The real sample uplink, with parts of uplink_message replaced.
     *
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    private function uplink(array $message = [], ?string $receivedAt = null): array
    {
        $uplink = json_decode((string) file_get_contents(base_path('tests/Fixtures/ttn_uplink_dds75.json')), true, flags: JSON_THROW_ON_ERROR);
        $uplink['uplink_message'] = array_merge($uplink['uplink_message'], $message);
        $uplink['received_at'] = $receivedAt ?? $uplink['received_at'];

        return $uplink;
    }
}
