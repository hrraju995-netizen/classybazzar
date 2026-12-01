@php($storefrontUrl = rtrim(config('services.storefront.url'), '/'))

<div class="flex items-center gap-2">
    <x-filament::button
        tag="a"
        :href="$storefrontUrl"
        target="_blank"
        rel="noopener noreferrer"
        icon="heroicon-o-arrow-top-right-on-square"
        color="gray"
        size="sm"
        labeled-from="md"
    >
        Live Preview
    </x-filament::button>

    <x-filament::button
        tag="a"
        :href="\App\Filament\Pages\MyAccountPage::getUrl()"
        icon="heroicon-o-user-circle"
        color="gray"
        size="sm"
        labeled-from="lg"
    >
        Account
    </x-filament::button>

    <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="inline-flex">
        @csrf
        <x-filament::button
            type="submit"
            icon="heroicon-o-arrow-right-on-rectangle"
            color="danger"
            size="sm"
            labeled-from="md"
        >
            Logout
        </x-filament::button>
    </form>
</div>
