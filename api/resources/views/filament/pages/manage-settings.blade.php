<x-filament-panels::page>
    <div class="cb-settings-nav">
        @foreach (\App\Filament\Pages\ManageSettings::quickNavSections() as $secKey => $secMeta)
            <a
                href="{{ \App\Filament\Pages\ManageSettings::getUrl(['section' => $secKey]) }}"
                class="cb-settings-pill {{ $this->section === $secKey ? 'is-active' : '' }}"
            >
                {{ $secMeta['label'] }}
            </a>
        @endforeach
    </div>

    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit">
                Save changes
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
