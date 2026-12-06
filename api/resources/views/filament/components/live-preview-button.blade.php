@php($storefrontUrl = rtrim((string) config('services.storefront.url'), '/'))

<div class="cb-topbar-actions">
    <a
        href="{{ $storefrontUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        title="Open Live Storefront"
        class="cb-topbar-btn cb-topbar-btn--neutral"
    >
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="cb-topbar-btn__icon">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
        </svg>
        <span class="cb-topbar-btn__label">Live Store</span>
    </a>

    <a
        href="{{ \App\Filament\Pages\MyAccountPage::getUrl() }}"
        title="My Account & Password"
        class="cb-topbar-btn cb-topbar-btn--neutral cb-topbar-btn--account"
    >
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="cb-topbar-btn__icon">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
        </svg>
        <span class="cb-topbar-btn__label">Account</span>
    </a>

    <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="cb-topbar-logout-form">
        @csrf
        <button
            type="submit"
            title="Sign out"
            class="cb-topbar-btn cb-topbar-btn--danger"
        >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="cb-topbar-btn__icon">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
            </svg>
            <span class="cb-topbar-btn__label">Logout</span>
        </button>
    </form>
</div>
