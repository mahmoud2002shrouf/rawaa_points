<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

class ComposeSettingsTest extends TestCase
{
    /** A setting that compose does not pass on cannot be changed on the server. */
    public function test_every_tuning_setting_reaches_the_containers(): void
    {
        preg_match_all("/env\('(RAWAA_[A-Z0-9_]+)'/", (string) file_get_contents(config_path('rawaa.php')), $matches);
        $compose = (string) file_get_contents(base_path('docker-compose.yml'));

        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $name) {
            $this->assertStringContainsString("{$name}: \${{$name}:-", $compose);
        }
    }
}
