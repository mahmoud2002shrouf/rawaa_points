<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class SwitchLocaleController extends Controller
{
    private const REMEMBER_MINUTES = 60 * 24 * 365;

    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(Locales::isSupported($locale), 404);

        Cookie::queue(Locales::COOKIE, $locale, self::REMEMBER_MINUTES);

        // Back to the page the switch was made on, but never to another site named by the Referer header.
        $previous = (string) $request->headers->get('referer');
        $sameSite = str_starts_with($previous, $request->getSchemeAndHttpHost().'/');

        return redirect()->to($sameSite ? $previous : '/admin');
    }
}
