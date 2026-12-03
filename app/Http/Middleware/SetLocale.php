<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Applies the language the visitor picked; without a valid choice APP_LOCALE stands. */
class SetLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(Locales::COOKIE);

        if (is_string($locale) && Locales::isSupported($locale)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
