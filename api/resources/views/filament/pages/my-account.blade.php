<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
            <x-filament::button type="submit" icon="heroicon-o-check-circle">
                Save Account & Password
            </x-filament::button>
        </div>
    </form>

    <div class="mt-8 rounded-xl border border-danger-500/30 bg-danger-500/5 p-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-semibold text-danger-600 dark:text-danger-400">Sign Out of Admin Panel</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400">Safely end your current admin session on this device.</p>
        </div>
        <form method="POST" action="{{ filament()->getLogoutUrl() }}">
            @csrf
            <x-filament::button type="submit" color="danger" icon="heroicon-o-arrow-right-on-rectangle">
                Logout Now
            </x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
