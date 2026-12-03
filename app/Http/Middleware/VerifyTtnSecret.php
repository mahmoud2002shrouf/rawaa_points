<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class VerifyTtnSecret
{
    public const MAX_FAILURES_PER_MINUTE = 30;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('services.ttn.webhook_secret');

        if (! is_string($expected) || $expected === '') {
            Log::error('ttn.webhook.secret_not_configured');

            return $this->reject($request);
        }

        $given = $request->header('X-TTN-Secret') ?? $request->bearerToken();

        if (! is_string($given) || ! hash_equals($expected, $given)) {
            return $this->reject($request);
        }

        return $next($request);
    }

    /** Only failures are throttled, so genuine TTN traffic is never limited. */
    private function reject(Request $request): Response
    {
        $key = 'ttn-auth-failure:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES_PER_MINUTE)) {
            return response()->json(['message' => 'Too many failed attempts.'], 429);
        }

        RateLimiter::hit($key);
        Log::warning('ttn.webhook.unauthorized', ['ip' => $request->ip()]);

        return response()->json(['message' => 'Unauthorized.'], 401);
    }
}
