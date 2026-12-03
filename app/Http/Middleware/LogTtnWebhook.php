<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\WebhookLog;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every webhook call from its final response, so rejected and crashed
 * requests are logged the same way as successful ones. Runs after the response is sent.
 */
class LogTtnWebhook
{
    private const MAX_RAW_BODY = 10000;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $status = $response->getStatusCode();

        // Flood protection: throttled callers leave no rows behind.
        if ($status === 429) {
            return;
        }

        // Never keep bodies sent by callers who failed authentication.
        $payload = $status === 401 ? [] : $this->payload($request);

        WebhookLog::create([
            'dev_eui' => $this->devEui($payload),
            'status_code' => $status,
            'payload' => $payload,
            'error_message' => $this->message($response),
        ]);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function payload(Request $request): array
    {
        $body = $request->getContent();
        $decoded = json_decode($body, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        return ['_raw' => str_replace("\0", '', mb_scrub(mb_substr($body, 0, self::MAX_RAW_BODY)))];
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    private function devEui(array $payload): ?string
    {
        $devEui = data_get($payload, 'end_device_ids.dev_eui');

        return is_string($devEui) ? Str::upper(Str::limit($devEui, 64, '')) : null;
    }

    /** The failure, or the reason a successful call stored nothing. */
    private function message(Response $response): ?string
    {
        $exception = $response instanceof JsonResponse || $response instanceof IlluminateResponse
            ? $response->exception
            : null;

        if ($exception !== null) {
            return Str::limit($exception->getMessage(), 1000);
        }

        if (! $response instanceof JsonResponse) {
            return null;
        }

        $data = $response->getData(true);
        $message = is_array($data) ? ($data['reason'] ?? $data['message'] ?? null) : null;

        return is_string($message) ? $message : null;
    }
}
