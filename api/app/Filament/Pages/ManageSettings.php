<?php

namespace App\Filament\Pages;

use App\Http\Controllers\Api\SettingController;
use App\Models\Category;
use App\Models\Setting;
use App\Services\Couriers\CourierException;
use App\Services\Couriers\PathaoCourier;
use App\Services\Couriers\SteadfastCourier;
use App\Services\StorefrontCache;
use App\Support\Media;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

use function Filament\Support\original_request;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    private const SLIDE_COUNT = 5;

    private const SETTINGS_SECTIONS = [
        'theme-settings' => ['label' => 'Theme & Colours', 'icon' => 'heroicon-o-paint-brush', 'sort' => 87],
        'logo-favicon' => ['label' => 'Logo & Favicon', 'icon' => 'heroicon-o-sparkles', 'sort' => 88],
        'branding' => ['label' => 'Store Identity & SEO', 'icon' => 'heroicon-o-building-storefront', 'sort' => 89],
        'hero-slider' => ['label' => 'Hero Slider', 'icon' => 'heroicon-o-photo', 'sort' => 90],
        'home-page' => ['label' => 'Home Page', 'icon' => 'heroicon-o-home', 'sort' => 91],
        'header' => ['label' => 'Header & Topbar', 'icon' => 'heroicon-o-bars-3', 'sort' => 92],
        'footer' => ['label' => 'Footer & Social', 'icon' => 'heroicon-o-bars-3-bottom-left', 'sort' => 93],
        'contact' => ['label' => 'Contact & Live Chat', 'icon' => 'heroicon-o-chat-bubble-left-right', 'sort' => 94],
        'shipping' => ['label' => 'Shipping & Delivery', 'icon' => 'heroicon-o-truck', 'sort' => 95],
        'payments' => ['label' => 'Payment Methods', 'icon' => 'heroicon-o-credit-card', 'sort' => 96],
        'tracking' => ['label' => 'Pixels & Tracking', 'icon' => 'heroicon-o-chart-bar', 'sort' => 97],
        'couriers' => ['label' => 'Courier API', 'icon' => 'heroicon-o-paper-airplane', 'sort' => 98],
        'auth-otp' => ['label' => 'Auth, Google & OTP', 'icon' => 'heroicon-o-shield-check', 'sort' => 99],
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static ?string $title = 'Site settings';
    protected static ?int $navigationSort = 90;
    protected string $view = 'filament.pages.manage-settings';

    public ?array $data = [];
    public string $section = 'branding';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAdminPermission('settings');
    }

    /** @return array<NavigationItem> */
    public static function getNavigationItems(): array
    {
        if (! static::canAccess()) {
            return [];
        }

        $items = [];

        foreach (self::SETTINGS_SECTIONS as $section => $configuration) {
            $items[] = NavigationItem::make($configuration['label'])
                ->key(static::class . '.' . $section)
                ->group('Site settings')
                ->icon($configuration['icon'])
                ->sort($configuration['sort'])
                ->url(static::getUrl(['section' => $section]))
                ->isActiveWhen(fn(): bool => original_request()->routeIs(static::getRouteName())
                    && original_request()->query('section', 'branding') === $section);
        }

        return $items;
    }

    public function getTitle(): string
    {
        return (self::SETTINGS_SECTIONS[$this->section]['label'] ?? 'Site') . ' settings';
    }

    /** @return array<string, mixed> */
    protected function definitions(): array
    {
        return [
            'site.name' => 'Classybazar',
            'site.tagline' => 'Gadgets & Accessories Store',
            'site.logo' => 'branding/header-logo.png',
            'site.footer_logo' => 'branding/footer-logo.png',
            'site.favicon' => 'branding/favicon.png',
            'site.meta_title' => 'Classybazar — Best Gadgets & Online Shopping in Bangladesh',
            'site.meta_description' => 'Shop genuine gadgets, electronics, fashion, and lifestyle essentials at Classybazar with fast delivery across Bangladesh.',
            'site.meta_keywords' => 'classybazar, online shopping bangladesh, gadgets, electronics, fashion',
            'site.currency' => 'BDT',
            'site.currency_symbol' => '৳',
            'order.prefix' => 'CB',

            'theme.primary_color' => '#eb6e1b',
            'theme.secondary_color' => '#111827',
            'theme.button_color' => '#eb6e1b',
            'theme.button_hover_color' => '#111827',
            'theme.button_text_color' => '#ffffff',
            'theme.badge_color' => '#ef4444',
            'theme.header_background' => '#ffffff',
            'theme.header_text_color' => '#111827',
            'theme.menubar_background' => '#ffffff',
            'theme.menubar_text_color' => '#111827',
            'theme.topbar_background' => '#111111',
            'theme.topbar_text_color' => '#fafafa',
            'theme.footer_background' => '#050505',
            'theme.footer_text_color' => '#ffffff',
            'theme.body_background' => '#ffffff',
            'theme.card_background' => '#ffffff',
            'theme.text_color' => '#111827',
            'theme.font_heading' => 'Poppins',
            'theme.font_body' => 'Inter',

            'header.show_topbar' => true,
            'header.show_search' => true,
            'header.sticky' => true,
            'header.topbar_text' => 'Summer Sale For All Items And Free Express Delivery - OFF 50%!',
            'header.topbar_link_label' => 'Shop Now',
            'header.topbar_link_url' => '/products',

            'footer.about' => 'Your trusted online destination for authentic gadgets, electronics, and lifestyle accessories across Bangladesh.',
            'footer.copyright' => '© ' . date('Y') . ' Classybazar. All rights reserved.',
            'footer.subscribe_title' => 'Subscribe',
            'footer.subscribe_text' => 'Get special offers and product updates.',
            'footer.social' => [
                ['platform' => 'facebook', 'url' => 'https://facebook.com'],
                ['platform' => 'instagram', 'url' => 'https://instagram.com'],
                ['platform' => 'youtube', 'url' => 'https://youtube.com'],
            ],

            'home.slider_enabled' => true,
            'home.slides' => SettingController::defaultHomeSlides(),
            'home.slider_autoplay' => true,
            'home.slider_arrows' => true,
            'home.slider_delay' => 4500,
            'home.fixed_category_sidebar' => false,
            'home.category_ids' => [],
            'home.sections' => $this->defaultHomeSections(),
            'home.support_items' => $this->defaultSupportItems(),
            'home.flash_sale_starts_at' => '',
            'home.flash_sale_ends_at' => '',

            'contact.phone' => '+880 1793-293600',
            'contact.email' => 'support@classybazar.com',
            'contact.address' => 'Dhaka, Bangladesh',
            'contact.working_hours' => 'Sat - Thu: 9:00 AM - 10:00 PM',
            'contact.whatsapp' => '8801793293600',
            'contact.messenger' => 'amarClassyBazar',
            'contact.show_floating_chat' => true,
            'contact.chat_buttons' => $this->defaultChatButtons(),

            'tracking.fb_pixel_id' => '',
            'tracking.ga_measurement_id' => '',
            'tracking.gtm_id' => '',
            'tracking.tiktok_pixel_id' => '',

            'shipping.inside_dhaka' => 7000,
            'shipping.outside_dhaka' => 13000,
            'shipping.free_above' => 0,
            'shipping.methods' => $this->defaultShippingMethods(),

            'payment.cod_enabled' => true,
            'payment.cod_title' => 'Cash on Delivery',
            'payment.cod_instructions' => 'Pay in cash when your order is delivered to your doorstep.',

            'payment.bkash_enabled' => false,
            'payment.bkash_title' => 'bKash',
            'payment.bkash_number' => '',
            'payment.bkash_type' => 'Personal',
            'payment.bkash_instructions' => 'Please Send Money to our bKash Personal number, then enter your bKash mobile number and Transaction ID (TrxID) below.',

            'payment.nagad_enabled' => false,
            'payment.nagad_title' => 'Nagad',
            'payment.nagad_number' => '',
            'payment.nagad_type' => 'Personal',
            'payment.nagad_instructions' => 'Please Send Money to our Nagad Personal number, then enter your Nagad mobile number and Transaction ID (TrxID) below.',

            'payment.rocket_enabled' => false,
            'payment.rocket_title' => 'Rocket',
            'payment.rocket_number' => '',
            'payment.rocket_type' => 'Personal',
            'payment.rocket_instructions' => 'Please Send Money to our Rocket Personal number, then enter your Rocket mobile number and Transaction ID (TrxID) below.',

            'payment.upay_enabled' => false,
            'payment.upay_title' => 'Upay',
            'payment.upay_number' => '',
            'payment.upay_type' => 'Personal',
            'payment.upay_instructions' => 'Please Send Money to our Upay Personal number, then enter your Upay mobile number and Transaction ID (TrxID) below.',

            'courier.steadfast.api_key' => '',
            'courier.steadfast.secret_key' => '',
            'courier.steadfast.base_url' => 'https://portal.packzy.com/api/v1',
            'courier.pathao.base_url' => 'https://api-hermes.pathao.com',
            'courier.pathao.client_id' => '',
            'courier.pathao.client_secret' => '',
            'courier.pathao.username' => '',
            'courier.pathao.password' => '',
            'courier.pathao.store_id' => '',
            'courier.pathao.city_id' => '',
            'courier.pathao.zone_id' => '',
            'courier.pathao.delivery_type' => 48,
            'courier.pathao.default_weight' => 0.5,

            'auth.require_email_otp' => true,
            'auth.require_phone_otp' => true,
            'auth.sms_provider' => 'bulksmsbd',
            'auth.sms_api_key' => '',
            'auth.sms_sender_id' => '',
            'auth.sms_custom_url' => '',
            'auth.google_client_id' => '',
            'auth.google_client_secret' => '',
        ];
    }

    public function mount(): void
    {
        $requestedSection = request()->query('section');

        if (is_string($requestedSection) && array_key_exists($requestedSection, self::SETTINGS_SECTIONS)) {
            $this->section = $requestedSection;
        }

        $data = [];

        foreach ($this->definitions() as $key => $default) {
            $val = Setting::get($key, $default);
            if ($key === 'home.slides' && (!is_array($val) || count($val) === 0)) {
                $val = SettingController::defaultHomeSlides();
                Setting::put('home.slides', $val);
            }
            if (in_array($key, ['site.logo', 'site.footer_logo', 'site.favicon'], true) && blank($val)) {
                $val = $default;
                Setting::put($key, $val);
            }
            $data[$this->fieldName($key)] = $val;
        }

        $data['site_logo_upload'] = null;
        $data['site_footer_logo_upload'] = null;
        $data['site_favicon_upload'] = null;
        $data['theme_preset'] = '';

        // Normalize unlimited hero slides array for Repeater CRUD
        $slides = is_array($data['home_slides'] ?? null) ? array_values($data['home_slides']) : SettingController::defaultHomeSlides();
        $data['home_slides'] = array_values(array_map(function ($s) {
            $s = is_array($s) ? $s : [];
            $s['is_active'] = (bool) ($s['is_active'] ?? true);
            $s['banner_mode'] = $s['banner_mode'] ?? 'custom_text';
            $s['show_button'] = (bool) ($s['show_button'] ?? true);
            $s['button_position'] = $s['button_position'] ?? 'bottom-left';
            $s['button_x'] = isset($s['button_x']) ? (int) $s['button_x'] : 8;
            $s['button_y'] = isset($s['button_y']) ? (int) $s['button_y'] : 78;
            $s['overlay_opacity'] = isset($s['overlay_opacity']) ? (int) $s['overlay_opacity'] : 75;
            $s['upload'] = null;

            return $s;
        }, $slides));

        foreach (['shipping_inside_dhaka', 'shipping_outside_dhaka', 'shipping_free_above'] as $field) {
            $data[$field] = Money::toTaka((int) ($data[$field] ?? 0));
        }

        // Hydrate dynamic shipping methods CRUD (convert poisha -> Taka)
        $rawMethods = $data['shipping_methods'] ?? null;
        if (! is_array($rawMethods) || count($rawMethods) === 0) {
            $rawMethods = [
                [
                    'id' => 'inside',
                    'name' => 'Inside Dhaka',
                    'charge' => Setting::get('shipping.inside_dhaka', 7000),
                    'estimated_days' => '1-2 Days',
                    'enabled' => true,
                ],
                [
                    'id' => 'outside',
                    'name' => 'Outside Dhaka',
                    'charge' => Setting::get('shipping.outside_dhaka', 13000),
                    'estimated_days' => '3-5 Days',
                    'enabled' => true,
                ],
            ];
        }
        $data['shipping_methods'] = array_values(array_map(function ($m) {
            $m = is_array($m) ? $m : [];
            $m['charge'] = Money::toTaka((int) ($m['charge'] ?? 0));
            $m['enabled'] = (bool) ($m['enabled'] ?? true);

            return $m;
        }, $rawMethods));

        // Hydrate floating chat buttons CRUD from legacy contact fields if not yet customized
        if (! is_array($data['contact_chat_buttons'] ?? null) || count($data['contact_chat_buttons']) === 0) {
            $data['contact_chat_buttons'] = $this->defaultChatButtons(
                (string) ($data['contact_whatsapp'] ?? '8801793293600'),
                (string) ($data['contact_messenger'] ?? 'amarClassyBazar'),
                (string) ($data['contact_phone'] ?? '+8801793293600'),
                (string) ($data['contact_email'] ?? 'support@classybazar.com'),
            );
        }

        $this->form->fill($data);
    }

    /**
     * @param  array<int, array<string, mixed>>  $slides
     * @return array<string, mixed>
     */
    protected function unpackSlidesToFields(array $slides): array
    {
        $fields = [];

        for ($i = 1; $i <= self::SLIDE_COUNT; $i++) {
            $slide = $slides[$i - 1] ?? null;
            $fields["slide_{$i}_is_active"] = $slide ? (bool) ($slide['is_active'] ?? true) : false;
            $fields["slide_{$i}_image"] = $slide['image'] ?? null;
            $fields["slide_{$i}_upload"] = null;
            $fields["slide_{$i}_eyebrow"] = $slide['eyebrow'] ?? '';
            $fields["slide_{$i}_title"] = $slide['title'] ?? '';
            $fields["slide_{$i}_description"] = $slide['description'] ?? '';
            $fields["slide_{$i}_button_label"] = $slide['button_label'] ?? 'Shop Now';
            $fields["slide_{$i}_button_url"] = $slide['button_url'] ?? '/products';
            $fields["slide_{$i}_secondary_button_label"] = $slide['secondary_button_label'] ?? '';
            $fields["slide_{$i}_secondary_button_url"] = $slide['secondary_button_url'] ?? '';
            $fields["slide_{$i}_text_align"] = $slide['text_align'] ?? 'left';
            $fields["slide_{$i}_overlay_opacity"] = $slide['overlay_opacity'] ?? 75;
            $fields["slide_{$i}_eyebrow_color"] = $slide['eyebrow_color'] ?? null;
            $fields["slide_{$i}_title_color"] = $slide['title_color'] ?? null;
            $fields["slide_{$i}_button_color"] = $slide['button_color'] ?? null;
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int, array<string, mixed>>
     */
    protected function packFieldsToSlides(array $state): array
    {
        $slides = [];

        for ($i = 1; $i <= self::SLIDE_COUNT; $i++) {
            $uploaded = $state["slide_{$i}_upload"] ?? null;
            if (is_array($uploaded)) {
                $uploaded = reset($uploaded) ?: null;
            }

            $image = filled($uploaded)
                ? (string) $uploaded
                : ($state["slide_{$i}_image"] ?? ($this->data["slide_{$i}_image"] ?? null));

            $title = trim((string) ($state["slide_{$i}_title"] ?? ''));
            $isActive = (bool) ($state["slide_{$i}_is_active"] ?? false);

            // Keep slide if it has an image or a title
            if (blank($image) && $title === '' && !$isActive) {
                continue;
            }

            $slides[] = [
                'image' => $image,
                'is_active' => $isActive,
                'eyebrow' => $state["slide_{$i}_eyebrow"] ?? '',
                'title' => $title !== '' ? $title : "Slide {$i}",
                'description' => $state["slide_{$i}_description"] ?? '',
                'button_label' => $state["slide_{$i}_button_label"] ?? 'Shop Now',
                'button_url' => $state["slide_{$i}_button_url"] ?? '/products',
                'secondary_button_label' => $state["slide_{$i}_secondary_button_label"] ?? '',
                'secondary_button_url' => $state["slide_{$i}_secondary_button_url"] ?? '',
                'text_align' => $state["slide_{$i}_text_align"] ?? 'left',
                'overlay_opacity' => (int) ($state["slide_{$i}_overlay_opacity"] ?? 75),
                'eyebrow_color' => $state["slide_{$i}_eyebrow_color"] ?? null,
                'title_color' => $state["slide_{$i}_title_color"] ?? null,
                'button_color' => $state["slide_{$i}_button_color"] ?? null,
            ];
        }

        return $slides;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->settingsTab()->getDefaultChildComponents())
            ->statePath('data');
    }

    protected function settingsTab(): Tab
    {
        return match ($this->section) {
            'theme-settings' => $this->themeSettingsTab(),
            'logo-favicon' => $this->logoFaviconTab(),
            'hero-slider' => $this->heroSliderTab(),
            'home-page' => $this->homePageTab(),
            'header' => $this->headerTab(),
            'footer' => $this->footerTab(),
            'contact' => $this->contactTab(),
            'shipping' => $this->shippingTab(),
            'payments' => $this->paymentsTab(),
            'tracking' => $this->trackingTab(),
            'couriers' => $this->couriersTab(),
            'auth-otp' => $this->authOtpTab(),
            default => $this->brandingTab(),
        };
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if ($this->section === 'hero-slider' && isset($state['home_slides']) && is_array($state['home_slides'])) {
            $slides = [];
            foreach (array_values($state['home_slides']) as $idx => $s) {
                if (! is_array($s)) {
                    continue;
                }
                $uploaded = $s['upload'] ?? null;
                if (is_array($uploaded)) {
                    $uploaded = reset($uploaded) ?: null;
                }
                $image = filled($uploaded) ? (string) $uploaded : ($s['image'] ?? null);
                if (blank($image) && blank($s['title'] ?? null)) {
                    continue;
                }
                $mode = $s['banner_mode'] ?? 'custom_text';
                $slides[] = [
                    'image' => $image,
                    'is_active' => (bool) ($s['is_active'] ?? true),
                    'banner_mode' => $mode,
                    'show_button' => (bool) ($s['show_button'] ?? true),
                    'button_position' => $s['button_position'] ?? 'bottom-left',
                    'button_x' => isset($s['button_x']) ? max(0, min(95, (int) $s['button_x'])) : 8,
                    'button_y' => isset($s['button_y']) ? max(0, min(95, (int) $s['button_y'])) : 78,
                    'eyebrow' => $mode === 'readymade' ? '' : ($s['eyebrow'] ?? ''),
                    'title' => $mode === 'readymade' ? '' : ($s['title'] ?? ''),
                    'description' => $mode === 'readymade' ? '' : ($s['description'] ?? ''),
                    'button_label' => $s['button_label'] ?? 'Shop Now',
                    'button_url' => $s['button_url'] ?? '/products',
                    'secondary_button_label' => $mode === 'readymade' ? '' : ($s['secondary_button_label'] ?? ''),
                    'secondary_button_url' => $mode === 'readymade' ? '' : ($s['secondary_button_url'] ?? ''),
                    'text_align' => $s['text_align'] ?? 'left',
                    'overlay_opacity' => $mode === 'readymade' ? 0 : (int) ($s['overlay_opacity'] ?? 75),
                    'eyebrow_color' => $s['eyebrow_color'] ?? null,
                    'title_color' => $s['title_color'] ?? null,
                    'button_color' => $s['button_color'] ?? null,
                    'button_text_color' => $s['button_text_color'] ?? null,
                ];
            }
            Setting::put('home.slides', $slides);
            $this->data['home_slides'] = array_map(fn ($sl) => array_merge($sl, ['upload' => null]), $slides);
        }

        if (in_array($this->section, ['branding', 'logo-favicon'], true)) {
            foreach ([
                'site_logo' => 'site_logo_upload',
                'site_footer_logo' => 'site_footer_logo_upload',
                'site_favicon' => 'site_favicon_upload',
            ] as $targetField => $uploadField) {
                $uploaded = $state[$uploadField] ?? null;
                if (is_array($uploaded)) {
                    $uploaded = reset($uploaded) ?: null;
                }
                if (filled($uploaded)) {
                    $state[$targetField] = (string) $uploaded;
                    $this->data[$targetField] = (string) $uploaded;
                    $this->data[$uploadField] = null;
                }
            }
        }

        foreach ($this->definitions() as $key => $default) {
            if ($key === 'home.slides') {
                continue;
            }

            $field = $this->fieldName($key);
            if (!array_key_exists($field, $state)) {
                continue;
            }

            $value = $state[$field];
            if (in_array($key, ['shipping.inside_dhaka', 'shipping.outside_dhaka', 'shipping.free_above'], true)) {
                $value = Money::toPoisha($value ?? 0);
            } elseif ($key === 'shipping.methods' && is_array($value)) {
                $normalizedMethods = [];
                foreach (array_values($value) as $idx => $m) {
                    if (! is_array($m)) {
                        continue;
                    }
                    $name = trim((string) ($m['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $id = trim((string) ($m['id'] ?? ''));
                    if ($id === '') {
                        $id = Str::slug($name) ?: 'zone-'.($idx + 1);
                    }
                    $poisha = Money::toPoisha($m['charge'] ?? 0);
                    $normalizedMethods[] = [
                        'id' => $id,
                        'name' => $name,
                        'charge' => $poisha,
                        'estimated_days' => trim((string) ($m['estimated_days'] ?? '2-4 Days')),
                        'enabled' => (bool) ($m['enabled'] ?? true),
                    ];

                    if ($id === 'inside') {
                        Setting::put('shipping.inside_dhaka', $poisha);
                    } elseif ($id === 'outside') {
                        Setting::put('shipping.outside_dhaka', $poisha);
                    }
                }
                $value = $normalizedMethods;
            }

            Setting::put($key, $value);
        }

        if ($this->section === 'couriers') {
            Cache::forget('pathao.access_token');
            Cache::forget('pathao.stores');
            Cache::forget('pathao.cities');
        }

        app(StorefrontCache::class)->flush(['settings', 'home', 'products', 'categories', 'pages']);
        Notification::make()->success()->title('Settings saved & storefront updated!')->send();
    }

    public function resetDefaultBranding(): void
    {
        $defaults = $this->definitions();
        foreach ($defaults as $key => $val) {
            if (str_starts_with($key, 'site.') || str_starts_with($key, 'theme.') || $key === 'order.prefix') {
                Setting::put($key, $val);
                $this->data[$this->fieldName($key)] = $val;
            }
        }
        $this->data['site_logo_upload'] = null;
        $this->data['site_footer_logo_upload'] = null;
        $this->data['site_favicon_upload'] = null;

        app(StorefrontCache::class)->flush(['settings', 'home']);
        Notification::make()->success()->title('Default branding, logos & colors restored!')->send();
    }

    public function resetDefaultSlides(): void
    {
        $defaults = SettingController::defaultHomeSlides();
        Setting::put('home.slides', $defaults);
        $this->data['home_slides'] = array_map(fn ($s) => array_merge($s, ['upload' => null]), $defaults);
        app(StorefrontCache::class)->flush(['settings', 'home']);
        Notification::make()->success()->title('Default hero slides restored!')->send();
    }

    protected function getHeaderActions(): array
    {
        $actions = [];

        if ($this->section === 'hero-slider') {
            $actions[] = Action::make('resetSlides')
                ->label('Restore default slides')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('This will replace current slides with the 3 default demo slides.')
                ->action('resetDefaultSlides');
        }

        if (in_array($this->section, ['branding', 'theme-settings', 'logo-favicon'], true)) {
            $actions[] = Action::make('resetBranding')
                ->label('Restore defaults')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('This will reset logos, favicon, and theme colours back to the default Classybazar branding.')
                ->action('resetDefaultBranding');
        }

        if ($this->section === 'couriers') {
            $actions[] = Action::make('testSteadfast')
                ->label('Test Steadfast')
                ->icon('heroicon-o-bolt')
                ->color('info')
                ->action(function (): void {
                    $this->save();
                    try {
                        $bal = app(SteadfastCourier::class)->balance();
                        Notification::make()->success()
                            ->title('Steadfast Connected Successfully!')
                            ->body('Current Steadfast Merchant Balance: ৳'.number_format((float) ($bal ?? 0), 2))
                            ->persistent()
                            ->send();
                    } catch (CourierException|\Throwable $e) {
                        Notification::make()->danger()
                            ->title('Steadfast Connection Failed')
                            ->body($e->getMessage())
                            ->persistent()
                            ->send();
                    }
                });

            $actions[] = Action::make('testPathao')
                ->label('Connect Pathao & Load Cities/Zones')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->action(function (): void {
                    $this->save();
                    try {
                        $pathao = app(PathaoCourier::class);
                        $pathao->accessToken(true);
                        $stores = $pathao->storeOptions(true);
                        $cities = $pathao->cityOptions(true);

                        if (blank($this->data['courier_pathao_store_id'] ?? null) && count($stores) > 0) {
                            $firstStoreId = array_key_first($stores);
                            $this->data['courier_pathao_store_id'] = (string) $firstStoreId;
                            Setting::put('courier.pathao.store_id', (string) $firstStoreId);
                        }

                        Notification::make()->success()
                            ->title('Pathao Connected! Stores, Cities & Zones Loaded')
                            ->body('Found '.count($stores).' store(s) and '.count($cities).' cities. Choose your Store, Default City & Default Zone below and click Save changes.')
                            ->persistent()
                            ->send();
                    } catch (CourierException|\Throwable $e) {
                        Notification::make()->danger()
                            ->title('Pathao Connection Failed')
                            ->body($e->getMessage())
                            ->persistent()
                            ->send();
                    }
                });
        }

        if ($this->section === 'tracking') {
            $actions[] = Action::make('pixelTestMode')
                ->label('Verify Pixels on Storefront')
                ->icon('heroicon-o-beaker')
                ->color('info')
                ->url(fn (): string => rtrim(config('services.storefront.url'), '/').'/?pixel_test=1')
                ->openUrlInNewTab();
        }

        $actions[] = Action::make('livePreview')
            ->label('Live Preview')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->url(fn(): string => rtrim(config('services.storefront.url'), '/'))
            ->openUrlInNewTab();

        $actions[] = Action::make('save')
            ->label('Save changes')
            ->icon('heroicon-o-check')
            ->action('save');

        return $actions;
    }

    protected function fieldName(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    /** @return array<int, array<string, mixed>> */
    protected function defaultHomeSections(): array
    {
        return [
            ['type' => 'flash_sales', 'enabled' => true, 'eyebrow' => 'Today\'s', 'title' => 'Flash Sales', 'limit' => 8],
            ['type' => 'categories', 'enabled' => true, 'eyebrow' => 'Categories', 'title' => 'Browse By Category', 'limit' => 12],
            ['type' => 'best_selling', 'enabled' => true, 'eyebrow' => 'This Month', 'title' => 'Best Selling Products', 'limit' => 4],
            ['type' => 'promo', 'enabled' => true, 'eyebrow' => 'Featured offer', 'title' => '', 'limit' => 1],
            ['type' => 'products', 'enabled' => true, 'eyebrow' => 'Our Products', 'title' => 'Explore Our Products', 'limit' => 8],
            ['type' => 'featured', 'enabled' => true, 'eyebrow' => 'Featured', 'title' => 'New Arrival', 'limit' => 4],
            ['type' => 'support', 'enabled' => true, 'eyebrow' => '', 'title' => '', 'limit' => 3],
        ];
    }

    /** @return array<int, array{title: string, description: string}> */
    protected function defaultSupportItems(): array
    {
        return [
            ['title' => 'FREE AND FAST DELIVERY', 'description' => 'Fast delivery across Bangladesh'],
            ['title' => '24/7 CUSTOMER SERVICE', 'description' => 'Friendly customer support whenever you need it'],
            ['title' => 'MONEY BACK GUARANTEE', 'description' => 'Simple returns and dependable purchase protection'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    protected function defaultShippingMethods(): array
    {
        return [
            [
                'id' => 'inside',
                'name' => 'Inside Dhaka',
                'charge' => 7000,
                'estimated_days' => '1-2 Days',
                'enabled' => true,
            ],
            [
                'id' => 'outside',
                'name' => 'Outside Dhaka',
                'charge' => 13000,
                'estimated_days' => '3-5 Days',
                'enabled' => true,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    protected function defaultChatButtons(
        string $whatsapp = '8801793293600',
        string $messenger = 'amarClassyBazar',
        string $phone = '+8801793293600',
        string $email = 'support@classybazar.com',
    ): array {
        return [
            ['enabled' => true, 'platform' => 'whatsapp', 'label' => 'WhatsApp', 'value' => $whatsapp],
            ['enabled' => true, 'platform' => 'messenger', 'label' => 'Messenger', 'value' => $messenger],
            ['enabled' => true, 'platform' => 'phone', 'label' => 'Call Us', 'value' => $phone],
            ['enabled' => true, 'platform' => 'email', 'label' => 'Email Us', 'value' => $email],
        ];
    }

    protected function homeSectionLabel(string $type): string
    {
        return match ($type) {
            'flash_sales' => 'Flash sales',
            'categories' => 'Categories',
            'best_selling' => 'Best selling products',
            'promo' => 'Featured promotion',
            'products' => 'Explore products',
            'featured' => 'New arrivals',
            'support' => 'Service highlights',
            default => 'Homepage section',
        };
    }

    protected function fonts(): array
    {
        return array_combine(
            $fonts = ['Poppins', 'Inter', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Nunito', 'Hind Siliguri', 'Noto Sans Bengali'],
            $fonts,
        );
    }

    /**
     * Unlimited Hero Slider CRUD + Readymade Banner Mode (no text / no shadow + movable button)
     * + Standard Text/Shadow Mode + Exact Size Measurement.
     *
     * @return array<int, Section>
     */
    protected function heroSliderSections(): array
    {
        return [
            Section::make('Hero slider global settings & size guide')
                ->description('Recommended Banner Size: 1200 × 450 px (or 1600 × 600 px, ~8:3 aspect ratio). Mobile view displays full width — keep important design elements inside the safe middle area. Formats: JPG, PNG, WebP up to 8 MB.')
                ->icon('heroicon-o-adjustments-horizontal')
                ->columns(3)
                ->schema([
                    Toggle::make('home_slider_enabled')
                        ->label('Show hero slider on homepage')
                        ->default(true),

                    Toggle::make('home_slider_autoplay')
                        ->label('Autoplay slides')
                        ->default(true),

                    Toggle::make('home_slider_arrows')
                        ->label('Show Next / Prev arrows')
                        ->default(true),

                    TextInput::make('home_slider_delay')
                        ->label('Slide duration')
                        ->suffix('ms')
                        ->prefixIcon('heroicon-o-clock')
                        ->numeric()
                        ->minValue(1500)
                        ->maxValue(20000)
                        ->default(4500),

                    Toggle::make('home_fixed_category_sidebar')
                        ->label('Keep category sidebar open beside slider')
                        ->helperText('Desktop: places the Browse Categories list on the left of the hero banner.')
                        ->default(false)
                        ->columnSpan(2),
                ]),

            Section::make('Hero Banners (Unlimited CRUD — Add as many slides as you want)')
                ->description('Add unlimited banners, drag to reorder, duplicate, enable/disable, or delete. Choose "Readymade Design Banner" when uploading pre-designed banners (e.g. from ChatGPT/Canva/Photoshop) so NO dark shadow or extra text covers your image — with an optional movable button!')
                ->icon('heroicon-o-photo')
                ->schema([
                    Repeater::make('home_slides')
                        ->hiddenLabel()
                        ->reorderable()
                        ->collapsible()
                        ->cloneable()
                        ->defaultItems(3)
                        ->addActionLabel('Add New Hero Banner Slide')
                        ->itemLabel(function (array $state): string {
                            $mode = ($state['banner_mode'] ?? 'custom_text') === 'readymade' ? '[Readymade Image]' : '[Text + Overlay]';
                            $status = ($state['is_active'] ?? true) ? 'Active ✅' : 'Hidden ❌';
                            $title = trim((string) ($state['title'] ?? '')) ?: ($state['button_label'] ?? 'Banner Slide');

                            return "{$mode} {$title} — {$status}";
                        })
                        ->schema([
                            Grid::make(['default' => 1, 'xl' => 12])->schema([
                                // Left: Image preview + Uploader with exact size measurements
                                Group::make([
                                    Hidden::make('image'),

                                    Placeholder::make('preview')
                                        ->label('Banner Preview')
                                        ->content(function ($get): HtmlString {
                                            $uploaded = $get('upload');
                                            if (is_array($uploaded)) {
                                                $uploaded = reset($uploaded) ?: null;
                                            }
                                            $path = is_string($uploaded) && filled($uploaded)
                                                ? $uploaded
                                                : $get('image');
                                            $url = Media::url(is_string($path) ? $path : null);
                                            $isReadymade = ($get('banner_mode') ?? 'custom_text') === 'readymade';

                                            if (! $url) {
                                                return new HtmlString(
                                                    '<div style="height:175px;border-radius:12px;border:2px dashed #64748b;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#94a3b8;font-size:12px;text-align:center;padding:12px;">'
                                                    .'<strong>No banner image uploaded yet</strong>'
                                                    .'<span style="margin-top:4px;">Recommended size: 1200 × 450 px (JPG / PNG / WebP)</span>'
                                                    .'</div>'
                                                );
                                            }

                                            $overlayHtml = $isReadymade
                                                ? ''
                                                : '<div style="position:absolute;inset:0;background:linear-gradient(90deg,rgba(0,0,0,0.72) 0%,rgba(0,0,0,0.15) 100%);display:flex;flex-direction:column;justify-content:flex-end;padding:14px;color:#fff;">'
                                                    .'<strong style="font-size:15px;">'.e((string) ($get('title') ?: '')).'</strong>'
                                                    .'</div>';

                                            return new HtmlString(
                                                '<div style="position:relative;height:185px;border-radius:12px;overflow:hidden;border:1px solid #334155;background:#0f172a;">'
                                                .'<img src="'.e($url).'" alt="Banner" style="width:100%;height:100%;object-fit:cover;display:block;" />'
                                                .$overlayHtml
                                                .'</div>'
                                            );
                                        }),

                                    FileUpload::make('upload')
                                        ->label('Upload / Replace Banner Image (1200 × 450 px)')
                                        ->image()
                                        ->disk('public')
                                        ->directory('homepage/slides')
                                        ->imagePreviewHeight('130')
                                        ->maxSize(8192)
                                        ->live()
                                        ->afterStateUpdated(function ($state, $set): void {
                                            if (is_string($state) && filled($state)) {
                                                $set('image', $state);
                                                $set('is_active', true);
                                            }
                                        })
                                        ->helperText('Recommended size: 1200 × 450 px (or 1600 × 600 px, 8:3 ratio). Max 8 MB (JPG, PNG, WebP).'),
                                ])->columnSpan(['xl' => 5]),

                                // Right: Mode & Controls
                                Group::make([
                                    Grid::make(6)->schema([
                                        Toggle::make('is_active')
                                            ->label('Show this banner')
                                            ->default(true)
                                            ->columnSpan(2),

                                        Select::make('banner_mode')
                                            ->label('Banner Mode')
                                            ->native(false)
                                            ->live()
                                            ->options([
                                                'readymade' => 'Readymade Design Banner (Image + Movable Button, NO Shadow/Text)',
                                                'custom_text' => 'Standard Banner (Image + Headline Text + Shadow Overlay)',
                                            ])
                                            ->default('custom_text')
                                            ->columnSpan(4),

                                        // --- Readymade Mode Controls ---
                                        Toggle::make('show_button')
                                            ->label('Show Button on Readymade Banner')
                                            ->helperText('Turn OFF if the button is already drawn inside the image (whole image will still link to Button URL).')
                                            ->default(true)
                                            ->live()
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'readymade')
                                            ->columnSpan(3),

                                        Select::make('button_position')
                                            ->label('Button Position on Banner')
                                            ->native(false)
                                            ->live()
                                            ->options([
                                                'bottom-left' => 'Bottom Left',
                                                'bottom-center' => 'Bottom Center',
                                                'bottom-right' => 'Bottom Right',
                                                'center-left' => 'Middle Left',
                                                'center' => 'Middle Center',
                                                'center-right' => 'Middle Right',
                                                'top-left' => 'Top Left',
                                                'top-center' => 'Top Center',
                                                'top-right' => 'Top Right',
                                                'custom_xy' => 'Custom Exact Position (Move X% / Y%)',
                                            ])
                                            ->default('bottom-left')
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'readymade' && (bool) $get('show_button'))
                                            ->columnSpan(3),

                                        TextInput::make('button_x')
                                            ->label('Horizontal Left Position (0% - 90%)')
                                            ->suffix('%')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(95)
                                            ->default(8)
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'readymade' && (bool) $get('show_button') && $get('button_position') === 'custom_xy')
                                            ->columnSpan(3),

                                        TextInput::make('button_y')
                                            ->label('Vertical Top Position (0% - 90%)')
                                            ->suffix('%')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(95)
                                            ->default(78)
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'readymade' && (bool) $get('show_button') && $get('button_position') === 'custom_xy')
                                            ->columnSpan(3),

                                        // --- Standard Text Mode Controls ---
                                        Select::make('text_align')
                                            ->label('Text alignment')
                                            ->native(false)
                                            ->options([
                                                'left' => 'Left aligned',
                                                'center' => 'Center aligned',
                                                'right' => 'Right aligned',
                                            ])
                                            ->default('left')
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'custom_text')
                                            ->columnSpan(3),

                                        TextInput::make('overlay_opacity')
                                            ->label('Dark Shadow Overlay % (0 = No Shadow)')
                                            ->suffix('%')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(95)
                                            ->default(75)
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'custom_text')
                                            ->columnSpan(3),

                                        TextInput::make('eyebrow')
                                            ->label('Small badge / top text (optional)')
                                            ->placeholder('e.g. MEMBER OFFER')
                                            ->maxLength(100)
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'custom_text')
                                            ->columnSpan(2),

                                        TextInput::make('title')
                                            ->label('Main headline (optional)')
                                            ->placeholder('e.g. Big savings on customer favourites')
                                            ->maxLength(180)
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'custom_text')
                                            ->columnSpan(4),

                                        Textarea::make('description')
                                            ->label('Subtitle / description (optional)')
                                            ->rows(2)
                                            ->maxLength(350)
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'custom_text')
                                            ->columnSpanFull(),

                                        // --- Shared Button Link & Styling ---
                                        TextInput::make('button_label')
                                            ->label('Button text')
                                            ->placeholder('Shop Now')
                                            ->default('Shop Now')
                                            ->columnSpan(3),

                                        TextInput::make('button_url')
                                            ->label('Button / Banner click URL')
                                            ->placeholder('/products')
                                            ->default('/products')
                                            ->columnSpan(3),

                                        ColorPicker::make('button_color')
                                            ->label('Button background colour')
                                            ->columnSpan(2),

                                        ColorPicker::make('button_text_color')
                                            ->label('Button text colour')
                                            ->columnSpan(2),

                                        ColorPicker::make('title_color')
                                            ->label('Headline colour')
                                            ->visible(fn ($get) => ($get('banner_mode') ?? 'custom_text') === 'custom_text')
                                            ->columnSpan(2),
                                    ]),
                                ])->columnSpan(['xl' => 7]),
                            ]),
                        ]),
                ]),
        ];
    }

    protected function heroSliderTab(): Tab
    {
        return Tab::make('Hero slider')
            ->icon('heroicon-o-photo')
            ->schema($this->heroSliderSections());
    }

    protected function brandingTab(): Tab
    {
        return Tab::make('Store Identity & SEO')->icon('heroicon-o-building-storefront')->schema([
            Section::make('Store identity & SEO meta')
                ->description('Store name, tagline, currency, order prefix, and default search engine meta tags.')
                ->icon('heroicon-o-building-storefront')
                ->columns(6)
                ->schema([
                    TextInput::make('site_name')
                        ->label('Store name')
                        ->prefixIcon('heroicon-o-building-storefront')
                        ->required()
                        ->columnSpan(3),

                    TextInput::make('site_tagline')
                        ->label('Store tagline / slogan')
                        ->prefixIcon('heroicon-o-chat-bubble-bottom-center-text')
                        ->placeholder('Gadgets & Accessories Store')
                        ->columnSpan(3),

                    TextInput::make('site_currency')
                        ->label('Currency code')
                        ->placeholder('BDT')
                        ->maxLength(10)
                        ->columnSpan(2),

                    TextInput::make('site_currency_symbol')
                        ->label('Currency symbol')
                        ->placeholder('৳')
                        ->maxLength(5)
                        ->columnSpan(2),

                    TextInput::make('order_prefix')
                        ->label('Order number prefix')
                        ->placeholder('CB')
                        ->maxLength(10)
                        ->helperText('Example: CB-261111-XXXX')
                        ->columnSpan(2),

                    TextInput::make('site_meta_title')
                        ->label('Default SEO Meta Title')
                        ->prefixIcon('heroicon-o-magnifying-glass')
                        ->placeholder('Classybazar — Best Gadgets & Online Shopping in Bangladesh')
                        ->maxLength(180)
                        ->columnSpan(3),

                    TextInput::make('site_meta_keywords')
                        ->label('SEO Meta Keywords')
                        ->prefixIcon('heroicon-o-tag')
                        ->placeholder('classybazar, gadgets, electronics, fashion')
                        ->maxLength(250)
                        ->columnSpan(3),

                    Textarea::make('site_meta_description')
                        ->label('Default SEO Meta Description')
                        ->rows(3)
                        ->maxLength(320)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    protected function logoFaviconTab(): Tab
    {
        return Tab::make('Logo & Favicon')->icon('heroicon-o-sparkles')->schema([
            Section::make('Store logos & browser favicon')
                ->description('Preview and upload your Header Logo, Footer Logo, and Browser Tab Favicon separately.')
                ->icon('heroicon-o-photo')
                ->columns(3)
                ->schema([
                    // 1. Header Logo
                    Group::make([
                        Hidden::make('site_logo'),
                        Placeholder::make('site_logo_preview')
                            ->label('Current Header Logo')
                            ->content(function ($get): HtmlString {
                                $path = $get('site_logo');
                                $url = filled($path) ? Media::url($path) : null;
                                if (!$url) {
                                    return new HtmlString('<div style="height:100px;border:2px dashed #cbd5e1;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:12px;">No header logo set</div>');
                                }

                                return new HtmlString(
                                    '<div style="height:100px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;display:flex;align-items:center;justify-content:center;padding:12px;">'
                                    . '<img src="' . e($url) . '" alt="Header Logo" style="max-height:76px;max-width:100%;object-fit:contain;" />'
                                    . '</div>'
                                );
                            }),
                        FileUpload::make('site_logo_upload')
                            ->label('Upload / Change Header Logo')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->live()
                            ->afterStateUpdated(function ($state, $set): void {
                                $file = is_array($state) ? (reset($state) ?: null) : $state;
                                if (filled($file) && is_string($file)) {
                                    $set('site_logo', $file);
                                }
                            })
                            ->helperText('Recommended: transparent PNG or SVG (around 200×70px).'),
                    ]),

                    // 2. Footer Logo
                    Group::make([
                        Hidden::make('site_footer_logo'),
                        Placeholder::make('site_footer_logo_preview')
                            ->label('Current Footer Logo')
                            ->content(function ($get): HtmlString {
                                $path = $get('site_footer_logo') ?: $get('site_logo');
                                $url = filled($path) ? Media::url($path) : null;
                                if (!$url) {
                                    return new HtmlString('<div style="height:100px;border:2px dashed #cbd5e1;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:12px;">No footer logo set</div>');
                                }

                                return new HtmlString(
                                    '<div style="height:100px;background:#0f172a;border:1px solid #1e293b;border-radius:12px;display:flex;align-items:center;justify-content:center;padding:12px;">'
                                    . '<img src="' . e($url) . '" alt="Footer Logo" style="max-height:76px;max-width:100%;object-fit:contain;" />'
                                    . '</div>'
                                );
                            }),
                        FileUpload::make('site_footer_logo_upload')
                            ->label('Upload / Change Footer Logo')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->live()
                            ->afterStateUpdated(function ($state, $set): void {
                                $file = is_array($state) ? (reset($state) ?: null) : $state;
                                if (filled($file) && is_string($file)) {
                                    $set('site_footer_logo', $file);
                                }
                            })
                            ->helperText('Displayed on dark footer background.'),
                    ]),

                    // 3. Browser Favicon
                    Group::make([
                        Hidden::make('site_favicon'),
                        Placeholder::make('site_favicon_preview')
                            ->label('Current Browser Favicon')
                            ->content(function ($get): HtmlString {
                                $path = $get('site_favicon');
                                $name = e((string) ($get('site_name') ?: 'Classybazar'));
                                $url = filled($path) ? Media::url($path) : null;
                                if (!$url) {
                                    return new HtmlString('<div style="height:100px;border:2px dashed #cbd5e1;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:12px;">No favicon set</div>');
                                }

                                return new HtmlString(
                                    '<div style="height:100px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;display:flex;align-items:center;justify-content:center;padding:12px;">'
                                    . '<div style="display:inline-flex;align-items:center;gap:10px;background:#ffffff;border:1px solid #cbd5e1;border-radius:10px;padding:10px 16px;box-shadow:0 2px 6px rgba(0,0,0,0.05);">'
                                    . '<img src="' . e($url) . '" alt="Favicon" style="width:28px;height:28px;object-fit:contain;border-radius:4px;" />'
                                    . '<span style="font-size:13px;font-weight:600;color:#0f172a;">' . $name . '</span>'
                                    . '</div>'
                                    . '</div>'
                                );
                            }),
                        FileUpload::make('site_favicon_upload')
                            ->label('Upload / Change Favicon')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->live()
                            ->afterStateUpdated(function ($state, $set): void {
                                $file = is_array($state) ? (reset($state) ?: null) : $state;
                                if (filled($file) && is_string($file)) {
                                    $set('site_favicon', $file);
                                }
                            })
                            ->helperText('Square PNG, SVG, or ICO (64×64px recommended).'),
                    ]),
                ]),
        ]);
    }

    protected function themeSettingsTab(): Tab
    {
        return Tab::make('Theme & Colours')->icon('heroicon-o-paint-brush')->schema([
            Section::make('Brand colour palette & live theme preview')
                ->description('Pick a one-click professional colour preset or customize every element of your storefront.')
                ->icon('heroicon-o-paint-brush')
                ->columns(4)
                ->schema([
                    Select::make('theme_preset')
                        ->label('Quick colour theme preset')
                        ->native(false)
                        ->placeholder('Select a preset to auto-fill colours...')
                        ->options([
                            'orange' => 'Classy Orange (Default — #EB6E1B)',
                            'indigo' => 'Royal Indigo (#4F46E5)',
                            'emerald' => 'Emerald Luxe (#059669)',
                            'crimson' => 'Crimson Red (#DB4444)',
                            'ocean' => 'Ocean Blue (#0284C7)',
                            'gold' => 'Midnight Gold (#D97706)',
                        ])
                        ->live()
                        ->afterStateUpdated(function (?string $state, $set): void {
                            $presets = [
                                'orange' => ['primary' => '#eb6e1b', 'secondary' => '#111827', 'button' => '#eb6e1b', 'hover' => '#111827', 'badge' => '#ef4444', 'topbar' => '#111111', 'footer' => '#050505'],
                                'indigo' => ['primary' => '#4f46e5', 'secondary' => '#1e1b4b', 'button' => '#4f46e5', 'hover' => '#312e81', 'badge' => '#ec4899', 'topbar' => '#1e1b4b', 'footer' => '#0f172a'],
                                'emerald' => ['primary' => '#059669', 'secondary' => '#064e3b', 'button' => '#059669', 'hover' => '#065f46', 'badge' => '#f59e0b', 'topbar' => '#064e3b', 'footer' => '#022c22'],
                                'crimson' => ['primary' => '#db4444', 'secondary' => '#111827', 'button' => '#db4444', 'hover' => '#991b1b', 'badge' => '#dc2626', 'topbar' => '#111827', 'footer' => '#09090b'],
                                'ocean' => ['primary' => '#0284c7', 'secondary' => '#0c4a6e', 'button' => '#0284c7', 'hover' => '#075985', 'badge' => '#f97316', 'topbar' => '#0c4a6e', 'footer' => '#082f49'],
                                'gold' => ['primary' => '#d97706', 'secondary' => '#1c1917', 'button' => '#d97706', 'hover' => '#92400e', 'badge' => '#ef4444', 'topbar' => '#1c1917', 'footer' => '#0c0a09'],
                            ];
                            if (!isset($presets[$state])) {
                                return;
                            }
                            $p = $presets[$state];
                            $set('theme_primary_color', $p['primary']);
                            $set('theme_secondary_color', $p['secondary']);
                            $set('theme_button_color', $p['button']);
                            $set('theme_button_hover_color', $p['hover']);
                            $set('theme_badge_color', $p['badge']);
                            $set('theme_topbar_background', $p['topbar']);
                            $set('theme_footer_background', $p['footer']);
                        })
                        ->columnSpan(2),

                    Placeholder::make('live_theme_preview')
                        ->label('Live Storefront Colour Preview')
                        ->content(function ($get): HtmlString {
                            $primary = e((string) ($get('theme_primary_color') ?: '#eb6e1b'));
                            $btnBg = e((string) ($get('theme_button_color') ?: '#eb6e1b'));
                            $btnText = e((string) ($get('theme_button_text_color') ?: '#ffffff'));
                            $topbarBg = e((string) ($get('theme_topbar_background') ?: '#111111'));
                            $topbarText = e((string) ($get('theme_topbar_text_color') ?: '#fafafa'));
                            $headerBg = e((string) ($get('theme_header_background') ?: '#ffffff'));
                            $headerText = e((string) ($get('theme_header_text_color') ?: '#111827'));
                            $badge = e((string) ($get('theme_badge_color') ?: '#ef4444'));
                            $footerBg = e((string) ($get('theme_footer_background') ?: '#050505'));
                            $footerText = e((string) ($get('theme_footer_text_color') ?: '#ffffff'));

                            return new HtmlString(
                                '<div style="border:1px solid #cbd5e1;border-radius:12px;overflow:hidden;font-size:11px;">'
                                . '<div style="background:' . $topbarBg . ';color:' . $topbarText . ';padding:5px 12px;text-align:center;font-weight:500;">Topbar Preview — Free Express Delivery!</div>'
                                . '<div style="background:' . $headerBg . ';color:' . $headerText . ';padding:10px 14px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #e2e8f0;">'
                                . '<span style="font-weight:800;color:' . $primary . ';">CLASSY BAZAR</span>'
                                . '<div style="display:flex;align-items:center;gap:8px;">'
                                . '<span style="background:' . $badge . ';color:#fff;padding:3px 8px;border-radius:999px;font-weight:700;font-size:10px;">-30% SALE</span>'
                                . '<span style="background:' . $btnBg . ';color:' . $btnText . ';padding:5px 12px;border-radius:6px;font-weight:600;">Shop Now</span>'
                                . '</div>'
                                . '</div>'
                                . '<div style="background:' . $footerBg . ';color:' . $footerText . ';padding:6px 12px;text-align:center;opacity:0.95;">Footer Preview</div>'
                                . '</div>'
                            );
                        })
                        ->columnSpan(2),

                    ColorPicker::make('theme_primary_color')->label('Primary brand accent')->live(),
                    ColorPicker::make('theme_secondary_color')->label('Secondary / dark accent')->live(),
                    ColorPicker::make('theme_button_color')->label('Button background')->live(),
                    ColorPicker::make('theme_button_hover_color')->label('Button hover colour')->live(),

                    ColorPicker::make('theme_button_text_color')->label('Button text colour')->live(),
                    ColorPicker::make('theme_badge_color')->label('Sale / discount badge')->live(),
                    ColorPicker::make('theme_topbar_background')->label('Topbar background')->live(),
                    ColorPicker::make('theme_topbar_text_color')->label('Topbar text colour')->live(),

                    ColorPicker::make('theme_header_background')->label('Header background')->live(),
                    ColorPicker::make('theme_header_text_color')->label('Header text colour')->live(),
                    ColorPicker::make('theme_menubar_background')->label('Menu bar background')->live(),
                    ColorPicker::make('theme_menubar_text_color')->label('Menu bar text colour')->live(),

                    ColorPicker::make('theme_body_background')->label('Page body background')->live(),
                    ColorPicker::make('theme_card_background')->label('Product card background')->live(),
                    ColorPicker::make('theme_text_color')->label('Main body text colour')->live(),
                    ColorPicker::make('theme_footer_background')->label('Footer background')->live(),

                    ColorPicker::make('theme_footer_text_color')->label('Footer text colour')->live(),
                    Select::make('theme_font_heading')->label('Heading Google Font')->options($this->fonts())->searchable()->native(false),
                    Select::make('theme_font_body')->label('Body Google Font')->options($this->fonts())->searchable()->native(false),
                ]),
        ]);
    }

    protected function homePageTab(): Tab
    {
        return Tab::make('Home page')->icon('heroicon-o-home')->schema([
            Section::make('Flash Sales Campaign Schedule (Start & End Date/Time)')
                ->description('Set the exact Start Date/Time and End Date/Time for the homepage Flash Sales countdown timer. The timer will count down accurately in real time without resetting on page refresh.')
                ->icon('heroicon-o-bolt')
                ->columns(2)
                ->schema([
                    DateTimePicker::make('home_flash_sale_starts_at')
                        ->label('Flash Sale Starts At')
                        ->native(false)
                        ->helperText('Optional: If set in the future, the storefront shows "Starts In" countdown.'),

                    DateTimePicker::make('home_flash_sale_ends_at')
                        ->label('Flash Sale Ends At')
                        ->native(false)
                        ->helperText('Set when the Flash Sale ends. Leave blank to hide the countdown timer.'),
                ]),

            Section::make('Category showcase')
                ->description('Choose which categories are highlighted on the homepage.')
                ->icon('heroicon-o-squares-2x2')
                ->schema([
                    Select::make('home_category_ids')->label('Categories shown on homepage')
                        ->multiple()->searchable()->preload()
                        ->options(fn() => Category::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                        ->helperText('Leave blank to show all active categories.'),
                ]),
            Section::make('Homepage sections')
                ->description('Drag to reorder. Disable any section you do not want to show.')
                ->icon('heroicon-o-rectangle-group')
                ->schema([
                    Repeater::make('home_sections')->hiddenLabel()->reorderable()->collapsible()
                        ->addable(false)->deletable(false)
                        ->itemLabel(fn(array $state) => $this->homeSectionLabel($state['type'] ?? ''))
                        ->columns(4)
                        ->schema([
                            Hidden::make('type'),
                            Toggle::make('enabled')->label('Show')->default(true),
                            TextInput::make('eyebrow')->label('Small heading')->maxLength(100),
                            TextInput::make('title')->label('Main heading')->maxLength(180)->columnSpan(2),
                            TextInput::make('limit')->label('Item limit')->numeric()->minValue(1)->maxValue(30),
                        ]),
                ]),
            Section::make('Service highlights')
                ->description('Trust badges and delivery guarantees shown near the bottom of the homepage.')
                ->icon('heroicon-o-shield-check')
                ->schema([
                    Repeater::make('home_support_items')->hiddenLabel()->reorderable()->minItems(1)->maxItems(4)
                        ->itemLabel(fn(array $state) => $state['title'] ?? 'Service highlight')->columns(2)
                        ->schema([
                            TextInput::make('title')->required()->maxLength(120),
                            TextInput::make('description')->required()->maxLength(220),
                        ]),
                ]),
        ]);
    }

    protected function headerTab(): Tab
    {
        return Tab::make('Header')->icon('heroicon-o-bars-3')->schema([
            Section::make('Header behaviour')
                ->description('Configure sticky navigation and the top search bar.')
                ->icon('heroicon-o-bars-3')
                ->columns(2)
                ->schema([
                    Toggle::make('header_sticky')->label('Sticky header on scroll')->default(true),
                    Toggle::make('header_show_search')->label('Show product search bar')->default(true),
                ]),
            Section::make('Top announcement bar')
                ->description('Display a promotional banner above the main header.')
                ->icon('heroicon-o-megaphone')
                ->columns(2)
                ->schema([
                    Toggle::make('header_show_topbar')->label('Show announcement bar')->live()->columnSpanFull(),
                    TextInput::make('header_topbar_text')->label('Announcement message')
                        ->placeholder('e.g. Summer Sale — Up to 50% Off + Free Express Delivery!')
                        ->columnSpanFull()
                        ->visible(fn($get) => $get('header_show_topbar')),
                    TextInput::make('header_topbar_link_label')->label('Action link text')
                        ->placeholder('Shop Now')
                        ->visible(fn($get) => $get('header_show_topbar')),
                    TextInput::make('header_topbar_link_url')->label('Action link URL')
                        ->placeholder('/products')
                        ->visible(fn($get) => $get('header_show_topbar')),
                ]),
        ]);
    }

    protected function footerTab(): Tab
    {
        return Tab::make('Footer')->icon('heroicon-o-bars-3-bottom-left')->schema([
            Section::make('Footer content & newsletter')
                ->description('Manage footer bio, copyright notice, and newsletter callout.')
                ->icon('heroicon-o-bars-3-bottom-left')
                ->columns(2)
                ->schema([
                    Textarea::make('footer_about')->label('About text')->rows(3)->columnSpanFull(),
                    TextInput::make('footer_subscribe_title')->label('Newsletter heading')->prefixIcon('heroicon-o-envelope'),
                    TextInput::make('footer_subscribe_text')->label('Newsletter description'),
                    TextInput::make('footer_copyright')->label('Copyright notice')->columnSpanFull(),
                ]),
            Section::make('Social media profiles')
                ->description('Links to your official social pages shown in the footer.')
                ->icon('heroicon-o-share')
                ->schema([
                    Repeater::make('footer_social')->hiddenLabel()->columns(2)
                        ->reorderable()->defaultItems(0)->addActionLabel('Add social link')
                        ->schema([
                            Select::make('platform')->native(false)->options([
                                'facebook' => 'Facebook',
                                'instagram' => 'Instagram',
                                'youtube' => 'YouTube',
                                'tiktok' => 'TikTok',
                                'linkedin' => 'LinkedIn',
                                'whatsapp' => 'WhatsApp',
                            ])->required(),
                            TextInput::make('url')->prefixIcon('heroicon-o-link')->url()->required(),
                        ]),
                ]),
        ]);
    }

    protected function contactTab(): Tab
    {
        return Tab::make('Contact')->icon('heroicon-o-phone')->schema([
            Section::make('Store contact details')
                ->description('Customer support phone, email, working hours, and physical address displayed on the Contact page and footer.')
                ->icon('heroicon-o-phone')
                ->columns(3)
                ->schema([
                    TextInput::make('contact_phone')->label('Support phone')->prefixIcon('heroicon-o-phone')->placeholder('+880 1XXX-XXXXXX'),
                    TextInput::make('contact_email')->label('Support email')->prefixIcon('heroicon-o-envelope')->email()->placeholder('support@classybazar.com'),
                    TextInput::make('contact_working_hours')->label('Working hours')->prefixIcon('heroicon-o-clock')->placeholder('Sat - Thu: 9:00 AM - 10:00 PM'),
                    Textarea::make('contact_address')->label('Physical address')->rows(3)->columnSpanFull(),
                ]),

            Section::make('Floating Quick-Contact Buttons (Full On/Off & CRUD)')
                ->description('Turn the entire floating menu On/Off, or individually enable/disable, edit, reorder, add, or delete any quick-contact button (WhatsApp, Messenger, Call, Email, Telegram, etc.).')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->schema([
                    Toggle::make('contact_show_floating_chat')
                        ->label('Master Switch: Show Floating Chat Menu on Storefront')
                        ->default(true)
                        ->live(),

                    Repeater::make('contact_chat_buttons')
                        ->label('Floating Buttons List')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(4)
                        ->addActionLabel('Add Another Floating Button')
                        ->itemLabel(fn (array $state): string => ($state['label'] ?? ucfirst((string) ($state['platform'] ?? 'Button'))).' — '.(($state['enabled'] ?? true) ? 'ON ✅' : 'OFF ❌'))
                        ->columns(4)
                        ->schema([
                            Toggle::make('enabled')
                                ->label('Button On / Off')
                                ->default(true)
                                ->inline(false)
                                ->live(),

                            Select::make('platform')
                                ->label('Button Type')
                                ->options([
                                    'whatsapp' => 'WhatsApp',
                                    'messenger' => 'Facebook Messenger',
                                    'phone' => 'Phone Call',
                                    'email' => 'Email',
                                    'telegram' => 'Telegram',
                                    'instagram' => 'Instagram',
                                    'custom' => 'Custom Link (URL)',
                                ])
                                ->native(false)
                                ->required()
                                ->live(),

                            TextInput::make('label')
                                ->label('Tooltip / Label')
                                ->placeholder('e.g. WhatsApp Us')
                                ->required(),

                            TextInput::make('value')
                                ->label('Number / Username / URL')
                                ->placeholder('88017XXXXXXXX or username or https://...')
                                ->helperText('WhatsApp: 88017... | Messenger: pageUsername | Phone: +88017... | Email: support@...')
                                ->required(),
                        ]),
                ]),
        ]);
    }

    protected function shippingTab(): Tab
    {
        return Tab::make('Shipping')->icon('heroicon-o-truck')->schema([
            Section::make('Free Delivery Threshold')
                ->description('Automatically waive delivery charges when a customer orders above a target amount.')
                ->icon('heroicon-o-gift')
                ->schema([
                    TextInput::make('shipping_free_above')
                        ->label('Free delivery on orders above (৳)')
                        ->prefix('৳')
                        ->numeric()
                        ->default(0)
                        ->helperText('Enter 0 to disable free delivery. Example: enter 2000 so orders of ৳2,000+ get FREE shipping.'),
                ]),

            Section::make('Delivery Zones & Shipping Charges (CRUD)')
                ->description('Create, edit, reorder, enable/disable, or delete as many delivery areas as you need (e.g. Inside Dhaka, Sub-Dhaka, Outside Dhaka, Express Delivery).')
                ->icon('heroicon-o-truck')
                ->schema([
                    Repeater::make('shipping_methods')
                        ->hiddenLabel()
                        ->reorderable()
                        ->collapsible()
                        ->minItems(1)
                        ->addActionLabel('Add New Delivery Zone / Method')
                        ->itemLabel(fn (array $state): string => ($state['name'] ?? 'Delivery Zone').' — ৳'.($state['charge'] ?? 0).(($state['enabled'] ?? true) ? '' : ' (Disabled)'))
                        ->columns(5)
                        ->schema([
                            Hidden::make('id'),

                            TextInput::make('name')
                                ->label('Delivery Area / Method Name')
                                ->placeholder('e.g. Dhaka Sub-Urban (Savar, Gazipur)')
                                ->required()
                                ->columnSpan(2),

                            TextInput::make('charge')
                                ->label('Delivery Charge')
                                ->prefix('৳')
                                ->numeric()
                                ->minValue(0)
                                ->default(70)
                                ->required()
                                ->columnSpan(1),

                            TextInput::make('estimated_days')
                                ->label('Est. Time')
                                ->placeholder('e.g. 1-2 Days')
                                ->default('2-3 Days')
                                ->columnSpan(1),

                            Toggle::make('enabled')
                                ->label('Active')
                                ->default(true)
                                ->inline(false)
                                ->columnSpan(1),
                        ]),
                ]),
        ]);
    }

    protected function paymentsTab(): Tab
    {
        return Tab::make('Payment Methods')->icon('heroicon-o-credit-card')->schema([
            Section::make('Cash on Delivery (ক্যাশ অন ডেলিভারি)')
                ->description('Allow customers to pay cash when products are delivered.')
                ->icon('heroicon-o-banknotes')
                ->columns(2)
                ->schema([
                    Toggle::make('payment_cod_enabled')->label('Enable Cash on Delivery')->default(true)->columnSpanFull(),
                    TextInput::make('payment_cod_title')->label('Display Title')->default('Cash on Delivery'),
                    Textarea::make('payment_cod_instructions')->label('Instructions / Note for Customers')->rows(2)->columnSpanFull(),
                ]),

            Section::make('bKash (বিকাশ)')
                ->description('Accept manual payments via bKash personal, agent or merchant account.')
                ->icon('heroicon-o-device-phone-mobile')
                ->columns(2)
                ->schema([
                    Toggle::make('payment_bkash_enabled')->label('Enable bKash')->default(false)->live()->columnSpanFull(),
                    TextInput::make('payment_bkash_title')->label('Display Title')->default('bKash'),
                    TextInput::make('payment_bkash_number')
                        ->label('bKash Account Number')
                        ->placeholder('01XXXXXXXXX')
                        ->required(fn ($get) => (bool) $get('payment_bkash_enabled')),
                    Select::make('payment_bkash_type')->label('Account Type')->options([
                        'Personal' => 'Personal (Send Money)',
                        'Merchant' => 'Merchant (Payment)',
                        'Agent' => 'Agent (Cash In)',
                    ])->default('Personal'),
                    Textarea::make('payment_bkash_instructions')->label('Payment Instructions for Customers')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Nagad (নগদ)')
                ->description('Accept manual payments via Nagad personal, agent or merchant account.')
                ->icon('heroicon-o-device-phone-mobile')
                ->columns(2)
                ->schema([
                    Toggle::make('payment_nagad_enabled')->label('Enable Nagad')->default(false)->live()->columnSpanFull(),
                    TextInput::make('payment_nagad_title')->label('Display Title')->default('Nagad'),
                    TextInput::make('payment_nagad_number')
                        ->label('Nagad Account Number')
                        ->placeholder('01XXXXXXXXX')
                        ->required(fn ($get) => (bool) $get('payment_nagad_enabled')),
                    Select::make('payment_nagad_type')->label('Account Type')->options([
                        'Personal' => 'Personal (Send Money)',
                        'Merchant' => 'Merchant (Payment)',
                        'Agent' => 'Agent (Cash In)',
                    ])->default('Personal'),
                    Textarea::make('payment_nagad_instructions')->label('Payment Instructions for Customers')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Rocket (রকেট)')
                ->description('Accept manual payments via Rocket personal, agent or merchant account.')
                ->icon('heroicon-o-device-phone-mobile')
                ->columns(2)
                ->schema([
                    Toggle::make('payment_rocket_enabled')->label('Enable Rocket')->default(false)->live()->columnSpanFull(),
                    TextInput::make('payment_rocket_title')->label('Display Title')->default('Rocket'),
                    TextInput::make('payment_rocket_number')
                        ->label('Rocket Account Number')
                        ->placeholder('01XXXXXXXXX-X')
                        ->required(fn ($get) => (bool) $get('payment_rocket_enabled')),
                    Select::make('payment_rocket_type')->label('Account Type')->options([
                        'Personal' => 'Personal (Send Money)',
                        'Merchant' => 'Merchant (Payment)',
                        'Agent' => 'Agent (Cash In)',
                    ])->default('Personal'),
                    Textarea::make('payment_rocket_instructions')->label('Payment Instructions for Customers')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Upay (উপায়)')
                ->description('Accept manual payments via Upay personal, agent or merchant account.')
                ->icon('heroicon-o-device-phone-mobile')
                ->columns(2)
                ->schema([
                    Toggle::make('payment_upay_enabled')->label('Enable Upay')->default(false)->live()->columnSpanFull(),
                    TextInput::make('payment_upay_title')->label('Display Title')->default('Upay'),
                    TextInput::make('payment_upay_number')
                        ->label('Upay Account Number')
                        ->placeholder('01XXXXXXXXX')
                        ->required(fn ($get) => (bool) $get('payment_upay_enabled')),
                    Select::make('payment_upay_type')->label('Account Type')->options([
                        'Personal' => 'Personal (Send Money)',
                        'Merchant' => 'Merchant (Payment)',
                        'Agent' => 'Agent (Cash In)',
                    ])->default('Personal'),
                    Textarea::make('payment_upay_instructions')->label('Payment Instructions for Customers')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    protected function trackingTab(): Tab
    {
        return Tab::make('Tracking')->icon('heroicon-o-chart-bar')->schema([
            Section::make('Marketing & analytics pixels')
                ->description('Enter your Pixel / Measurement IDs below, save changes, then click "Verify Pixels on Storefront" at top-right to see live diagnostics of PageView, ViewContent, AddToCart, InitiateCheckout, and Purchase events.')
                ->icon('heroicon-o-chart-bar')
                ->columns(2)
                ->schema([
                    Placeholder::make('pixel_status_summary')
                        ->label('Active Tracking Status')
                        ->content(function ($get): HtmlString {
                            $items = [
                                'Facebook Pixel' => $get('tracking_fb_pixel_id'),
                                'Google Analytics 4' => $get('tracking_ga_measurement_id'),
                                'Google Tag Manager' => $get('tracking_gtm_id'),
                                'TikTok Pixel' => $get('tracking_tiktok_pixel_id'),
                            ];
                            $badges = [];
                            foreach ($items as $name => $val) {
                                $active = filled($val);
                                $bg = $active ? '#065f46' : '#1e293b';
                                $fg = $active ? '#a7f3d0' : '#94a3b8';
                                $status = $active ? 'ACTIVE ('.e((string) $val).')' : 'Not configured';
                                $badges[] = "<span style=\"display:inline-block;padding:5px 10px;border-radius:8px;background:{$bg};color:{$fg};font-size:12px;font-weight:600;margin-right:8px;margin-bottom:6px;\">{$name}: {$status}</span>";
                            }

                            return new HtmlString('<div>'.implode('', $badges).'</div>');
                        })
                        ->columnSpanFull(),

                    TextInput::make('tracking_fb_pixel_id')->label('Facebook Pixel ID')->prefixIcon('heroicon-o-code-bracket')->placeholder('e.g. 123456789012345')->live(onBlur: true),
                    TextInput::make('tracking_ga_measurement_id')->label('Google Analytics 4 ID')->prefixIcon('heroicon-o-chart-pie')->placeholder('G-XXXXXXX')->live(onBlur: true),
                    TextInput::make('tracking_gtm_id')->label('Google Tag Manager ID')->prefixIcon('heroicon-o-tag')->placeholder('GTM-XXXXXX')->live(onBlur: true),
                    TextInput::make('tracking_tiktok_pixel_id')->label('TikTok Pixel ID')->prefixIcon('heroicon-o-video-camera')->placeholder('e.g. CXXXXXXXXXXXXXXX')->live(onBlur: true),
                ]),
        ]);
    }

    protected function couriersTab(): Tab
    {
        return Tab::make('Couriers')->icon('heroicon-o-paper-airplane')->schema([
            Section::make('Steadfast Courier')
                ->description('Enter your API Key & Secret Key from portal.packzy.com, then click "Test Steadfast" in the top-right header to verify connection & balance. Includes 1-click Parcel Booking + Customer Fraud Check.')
                ->icon('heroicon-o-truck')
                ->columns(2)
                ->schema([
                    TextInput::make('courier_steadfast_api_key')->label('API Key')->password()->revealable(),
                    TextInput::make('courier_steadfast_secret_key')->label('Secret Key')->password()->revealable(),
                    TextInput::make('courier_steadfast_base_url')->label('Base URL')->prefixIcon('heroicon-o-globe-alt')->default('https://portal.packzy.com/api/v1')->columnSpanFull(),
                ]),
            Section::make('Pathao Courier')
                ->description('Enter your Pathao Hermes API credentials, click "Connect Pathao & Load Cities/Zones" in the top-right header to auto-load your Store, Default City & Default Zone dropdowns, then click Save changes.')
                ->icon('heroicon-o-paper-airplane')
                ->columns(2)
                ->schema([
                    TextInput::make('courier_pathao_base_url')->label('Base URL')->prefixIcon('heroicon-o-globe-alt')->default('https://api-hermes.pathao.com')->columnSpanFull(),
                    TextInput::make('courier_pathao_client_id')->label('Client ID'),
                    TextInput::make('courier_pathao_client_secret')->label('Client Secret')->password()->revealable(),
                    TextInput::make('courier_pathao_username')->label('Username / Merchant Email'),
                    TextInput::make('courier_pathao_password')->label('Password')->password()->revealable(),

                    Select::make('courier_pathao_store_id')
                        ->label('Pathao Store')
                        ->options(function (): array {
                            $stores = app(PathaoCourier::class)->storeOptions();
                            $current = Setting::get('courier.pathao.store_id');
                            if (filled($current) && ! isset($stores[(int) $current])) {
                                $stores[(int) $current] = "Store ID: {$current}";
                            }

                            return $stores;
                        })
                        ->searchable()
                        ->native(false)
                        ->placeholder('Click "Connect Pathao & Load Cities/Zones" above to load stores')
                        ->helperText('Or enter numeric Store ID if known — auto-populated when Pathao connects.'),

                    Select::make('courier_pathao_city_id')
                        ->label('Default Recipient City')
                        ->options(fn (): array => app(PathaoCourier::class)->cityOptions())
                        ->searchable()
                        ->native(false)
                        ->live()
                        ->default(1)
                        ->afterStateUpdated(fn ($set) => $set('courier_pathao_zone_id', null))
                        ->helperText('Select default city (e.g. Dhaka = City ID 1).'),

                    Select::make('courier_pathao_zone_id')
                        ->label('Default Recipient Zone')
                        ->options(function ($get): array {
                            $cityId = (int) ($get('courier_pathao_city_id') ?: 1);

                            return app(PathaoCourier::class)->zoneOptions($cityId);
                        })
                        ->searchable()
                        ->native(false)
                        ->default(1)
                        ->helperText('Zones load automatically from Pathao for the selected City once API credentials are connected.'),

                    Select::make('courier_pathao_delivery_type')->label('Delivery type')->native(false)
                        ->options([48 => 'Normal Delivery (48h)', 12 => 'On Demand / Express (12h)'])->default(48),
                    TextInput::make('courier_pathao_default_weight')->label('Default weight (kg)')->suffix('kg')->numeric()->default(0.5),
                ]),
        ]);
    }

    protected function authOtpTab(): Tab
    {
        $callbackUrl = rtrim((string) config('app.url'), '/').'/api/auth/google/callback';

        return Tab::make('Auth, Google & OTP')->icon('heroicon-o-shield-check')->schema([
            Section::make('Customer Signup OTP Verification (Anti-Fake / Anti-Fraud Signup)')
                ->description('Require 6-digit OTP verification when new customers register with an Email address or Bangladeshi Mobile Number.')
                ->icon('heroicon-o-key')
                ->columns(2)
                ->schema([
                    Toggle::make('auth_require_email_otp')
                        ->label('Require Email OTP Verification on Email Signup')
                        ->helperText('Sends a 6-digit verification code to the customer email before creating the account.')
                        ->default(true),

                    Toggle::make('auth_require_phone_otp')
                        ->label('Require SMS OTP Verification on Phone Signup')
                        ->helperText('Sends a 6-digit SMS code to the mobile number (requires SMS Gateway API key below).')
                        ->default(true),

                    Select::make('auth_sms_provider')
                        ->label('Bangladesh SMS Gateway Provider')
                        ->native(false)
                        ->options([
                            'bulksmsbd' => 'BulkSMSBD (bulksmsbd.net)',
                            'mimsms' => 'MiMSMS',
                            'greenweb' => 'GreenWeb BD SMS',
                            'custom' => 'Custom HTTP GET URL ({phone} & {message} placeholders)',
                        ])
                        ->default('bulksmsbd'),

                    TextInput::make('auth_sms_api_key')
                        ->label('SMS Gateway API Key / Token')
                        ->password()
                        ->revealable()
                        ->placeholder('Enter your SMS API Key'),

                    TextInput::make('auth_sms_sender_id')
                        ->label('SMS Sender ID (Masking / Non-Masking)')
                        ->placeholder('e.g. 88096176XXXXX'),

                    TextInput::make('auth_sms_custom_url')
                        ->label('Custom SMS URL Template (only if Custom selected)')
                        ->placeholder('https://example.com/sms?to={phone}&msg={message}'),
                ]),

            Section::make('1-Click Google OAuth Sign-In (No Popup Form)')
                ->description("Configure Google OAuth 2.0 so clicking 'Continue with Google' signs the customer in directly with 1 click and pulls their real Google profile photo. Authorized Redirect URI: {$callbackUrl}")
                ->icon('heroicon-o-globe-alt')
                ->columns(2)
                ->schema([
                    TextInput::make('auth_google_client_id')
                        ->label('Google OAuth Client ID')
                        ->placeholder('xxxx.apps.googleusercontent.com'),

                    TextInput::make('auth_google_client_secret')
                        ->label('Google OAuth Client Secret')
                        ->password()
                        ->revealable()
                        ->placeholder('GOCSPX-xxxxxxxx'),
                ]),
        ]);
    }
}
