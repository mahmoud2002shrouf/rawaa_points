<?php

declare(strict_types=1);

namespace App\Filament\Forms;

use Filament\Forms\Components\Field;
use Illuminate\Support\Str;

/**
 * A map that fills the sibling latitude and longitude fields, by clicking, dragging the pin
 * or asking the browser where it is. It stores nothing of its own.
 */
class MapPicker extends Field
{
    protected string $view = 'filament.forms.map-picker';

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrated(false);
        $this->columnSpanFull();
    }

    public function getSiblingStatePath(string $name): string
    {
        $path = $this->getStatePath();

        return str_contains($path, '.') ? Str::beforeLast($path, '.').'.'.$name : $name;
    }
}
