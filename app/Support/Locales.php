<?php

declare(strict_types=1);

namespace App\Support;

final class Locales
{
    public const COOKIE = 'rawaa_locale';

    /**
     * @return array<string, string> code => the language's own name
     */
    public static function all(): array
    {
        /** @var array<string, string> $locales */
        $locales = config()->array('rawaa.locales');

        return $locales;
    }

    public static function isSupported(string $locale): bool
    {
        return array_key_exists($locale, self::all());
    }
}
