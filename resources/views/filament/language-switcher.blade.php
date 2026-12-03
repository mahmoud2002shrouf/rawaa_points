<div style="display: flex; justify-content: center;">
    @foreach (\App\Support\Locales::all() as $code => $name)
        @continue($code === app()->getLocale())

        <x-filament::link :href="route('locale.switch', $code)" icon="heroicon-o-language" :lang="$code">
            {{ $name }}
        </x-filament::link>
    @endforeach
</div>
