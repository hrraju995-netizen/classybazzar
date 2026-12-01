<?php

namespace App\Services\Couriers;

use App\Models\Order;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Pathao Courier merchant Hermes API.
 */
class PathaoCourier
{
    public const NAME = 'pathao';

    /**
     * Standard Pathao Hermes Bangladesh City IDs fallback so admins can
     * immediately pick a Default City even before live token lookup runs.
     *
     * @var array<int, string>
     */
    public const FALLBACK_CITIES = [
        1 => 'Dhaka (City ID: 1)',
        2 => 'Chittagong (City ID: 2)',
        3 => 'Sylhet (City ID: 3)',
        4 => 'Rajshahi (City ID: 4)',
        5 => 'Khulna (City ID: 5)',
        6 => 'Barisal (City ID: 6)',
        7 => 'Rangpur (City ID: 7)',
        8 => 'Mymensingh (City ID: 8)',
        9 => 'Comilla (City ID: 9)',
        10 => 'Gazipur (City ID: 10)',
        11 => 'Narayanganj (City ID: 11)',
        12 => 'Savar (City ID: 12)',
        14 => "Cox's Bazar (City ID: 14)",
        16 => 'Bogura (City ID: 16)',
        20 => 'Jashore (City ID: 20)',
        22 => 'Tangail (City ID: 22)',
        26 => 'Faridpur (City ID: 26)',
        32 => 'Noakhali (City ID: 32)',
        35 => 'Feni (City ID: 35)',
        40 => 'Brahmanbaria (City ID: 40)',
        52 => 'Dinajpur (City ID: 52)',
        55 => 'Kushtia (City ID: 55)',
        58 => 'Pabna (City ID: 58)',
    ];

    public function hasAuthCredentials(): bool
    {
        return filled(Setting::get('courier.pathao.client_id'))
            && filled(Setting::get('courier.pathao.client_secret'))
            && filled(Setting::get('courier.pathao.username'))
            && filled(Setting::get('courier.pathao.password'));
    }

    public function isConfigured(): bool
    {
        return $this->hasAuthCredentials()
            && filled(Setting::get('courier.pathao.store_id'));
    }

    public function createConsignment(Order $order, ?int $cityId = null, ?int $zoneId = null): CourierResult
    {
        if (!$this->isConfigured()) {
            throw new CourierException(
                'Pathao is not fully configured. Client ID, Secret, Username, Password and Store ID are required under Site Settings -> Courier API.'
            );
        }

        $phone = $this->cleanPhone((string) $order->phone);
        $address = trim((string) $order->address);
        // Pathao requires recipient_address to be at least 10 characters long.
        if (mb_strlen($address) < 10) {
            $address = trim($address . ', Dhaka, Bangladesh', ', ');
        }

        $resolvedCity = $cityId ?: (int) (Setting::get('courier.pathao.city_id') ?: 1);
        $resolvedZone = $zoneId ?: (int) (Setting::get('courier.pathao.zone_id') ?: 1);

        $response = Http::timeout(25)
            ->withToken($this->accessToken())
            ->acceptJson()
            ->post($this->baseUrl() . '/aladdin/api/v1/orders', [
                'store_id' => (int) Setting::get('courier.pathao.store_id'),
                'merchant_order_id' => $order->order_number,
                'recipient_name' => mb_strlen(trim((string) $order->customer_name)) >= 3 ? trim((string) $order->customer_name) : 'Customer ' . $order->customer_name,
                'recipient_phone' => $phone,
                'recipient_address' => $address,
                'recipient_city' => $resolvedCity > 0 ? $resolvedCity : 1,
                'recipient_zone' => $resolvedZone > 0 ? $resolvedZone : 1,
                'delivery_type' => (int) (Setting::get('courier.pathao.delivery_type') ?: 48),
                'item_type' => 2, // parcel
                'item_quantity' => max(1, (int) $order->items()->sum('quantity')),
                'item_weight' => max(0.5, (float) (Setting::get('courier.pathao.default_weight') ?: 0.5)),
                'amount_to_collect' => $order->payment_status === 'paid'
                    ? 0
                    : (int) round(Money::toTaka($order->total)),
                'item_description' => $order->items->pluck('title')->implode(', '),
                'special_instruction' => $order->note ?? '',
            ]);

        if ($response->failed()) {
            throw new CourierException(
                'Pathao rejected the request (' . $response->status() . '): ' . $response->body()
            );
        }

        $data = $response->json('data') ?? [];

        if (blank($data['consignment_id'] ?? null)) {
            throw new CourierException($response->json('message') ?? 'Pathao returned no consignment id.');
        }

        return new CourierResult(
            consignmentId: (string) $data['consignment_id'],
            trackingCode: (string) ($data['consignment_id'] ?? ''),
            deliveryFee: isset($data['delivery_fee']) ? (float) $data['delivery_fee'] : null,
            raw: $response->json() ?? [],
        );
    }

    public function accessToken(bool $forceRefresh = false): string
    {
        if ($forceRefresh) {
            Cache::forget('pathao.access_token');
        }

        return Cache::remember('pathao.access_token', now()->addHours(10), function () {
            $response = Http::timeout(20)
                ->acceptJson()
                ->post($this->baseUrl() . '/aladdin/api/v1/issue-token', [
                    'client_id' => trim((string) Setting::get('courier.pathao.client_id')),
                    'client_secret' => trim((string) Setting::get('courier.pathao.client_secret')),
                    'grant_type' => 'password',
                    'username' => trim((string) Setting::get('courier.pathao.username')),
                    'password' => (string) Setting::get('courier.pathao.password'),
                ]);

            $token = $response->json('access_token');

            if (blank($token)) {
                throw new CourierException('Pathao authentication failed (' . $response->status() . '): ' . $response->body());
            }

            return (string) $token;
        });
    }

    /**
     * Fetch merchant's Pathao stores as [store_id => "Store Name (ID: X)"].
     *
     * @return array<int, string>
     */
    public function storeOptions(bool $forceRefresh = false): array
    {
        if (!$this->hasAuthCredentials()) {
            return [];
        }

        if ($forceRefresh) {
            Cache::forget('pathao.stores');
        }

        try {
            return Cache::remember('pathao.stores', now()->addHours(2), function () {
                $rows = $this->lookup('/aladdin/api/v1/stores', 'store_id', 'store_name');
                $opts = [];
                foreach ($rows as $r) {
                    $opts[(int) $r['id']] = "{$r['name']} (Store ID: {$r['id']})";
                }

                return $opts;
            });
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Return [city_id => "City Name (ID: X)"], using live Pathao API when credentials exist,
     * falling back to standard Pathao Bangladesh City IDs.
     *
     * @return array<int, string>
     */
    public function cityOptions(bool $forceRefresh = false): array
    {
        if (!$this->hasAuthCredentials()) {
            return self::FALLBACK_CITIES;
        }

        if ($forceRefresh) {
            Cache::forget('pathao.cities');
        }

        try {
            $live = Cache::remember('pathao.cities', now()->addHours(24), function () {
                $rows = $this->cities();
                $opts = [];
                foreach ($rows as $r) {
                    $opts[(int) $r['id']] = trim($r['name']) . " (City ID: {$r['id']})";
                }

                return $opts;
            });

            return $live !== [] ? $live : self::FALLBACK_CITIES;
        } catch (\Throwable) {
            return self::FALLBACK_CITIES;
        }
    }

    /**
     * Return [zone_id => "Zone Name (Zone ID: X)"] for a selected city.
     *
     * @return array<int, string>
     */
    public function zoneOptions(int $cityId, bool $forceRefresh = false): array
    {
        if ($cityId <= 0 || !$this->hasAuthCredentials()) {
            return [
                1 => 'Default / Central Zone (Zone ID: 1 — enter Pathao API credentials & click Fetch to load all zones)',
            ];
        }

        $cacheKey = "pathao.zones.{$cityId}";
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        try {
            $live = Cache::remember($cacheKey, now()->addHours(24), function () use ($cityId) {
                $rows = $this->zones($cityId);
                $opts = [];
                foreach ($rows as $r) {
                    $opts[(int) $r['id']] = trim($r['name']) . " (Zone ID: {$r['id']})";
                }

                return $opts;
            });

            return $live !== [] ? $live : [1 => 'Zone ID: 1'];
        } catch (\Throwable) {
            return [1 => 'Default Zone (Zone ID: 1)'];
        }
    }

    /** @return array<int, array{id: int, name: string}> */
    public function cities(): array
    {
        return $this->lookup('/aladdin/api/v1/city-list', 'city_id', 'city_name');
    }

    /** @return array<int, array{id: int, name: string}> */
    public function zones(int $cityId): array
    {
        return $this->lookup("/aladdin/api/v1/cities/{$cityId}/zone-list", 'zone_id', 'zone_name');
    }

    /**
     * Query Pathao customer delivery success history by phone number.
     *
     * @return array{configured: bool, ok: bool, total: int, delivered: int, cancelled: int, message?: string}
     */
    public function fraudCheck(string $phone): array
    {
        if (!$this->hasAuthCredentials()) {
            return [
                'configured' => false,
                'ok' => false,
                'total' => 0,
                'delivered' => 0,
                'cancelled' => 0,
                'message' => 'Pathao API credentials not configured in Courier API settings.',
            ];
        }

        $cleanPhone = $this->cleanPhone($phone);

        try {
            $response = Http::timeout(12)
                ->withToken($this->accessToken())
                ->acceptJson()
                ->post($this->baseUrl() . '/aladdin/api/v1/user/success', [
                    'phone' => $cleanPhone,
                ]);

            if ($response->failed()) {
                return [
                    'configured' => true,
                    'ok' => false,
                    'total' => 0,
                    'delivered' => 0,
                    'cancelled' => 0,
                    'message' => 'HTTP ' . $response->status(),
                ];
            }

            $data = $response->json('data') ?? $response->json() ?? [];
            $customer = $data['customer'] ?? $data;
            $delivered = (int) ($customer['successful_delivery'] ?? $customer['delivered'] ?? 0);
            $total = (int) ($customer['total_delivery'] ?? $customer['total'] ?? $delivered);
            $cancelled = max(0, $total - $delivered);

            return [
                'configured' => true,
                'ok' => true,
                'total' => $total,
                'delivered' => $delivered,
                'cancelled' => $cancelled,
            ];
        } catch (\Throwable $e) {
            return [
                'configured' => true,
                'ok' => false,
                'total' => 0,
                'delivered' => 0,
                'cancelled' => 0,
                'message' => $e->getMessage(),
            ];
        }
    }

    protected function lookup(string $path, string $idKey, string $nameKey): array
    {
        $response = Http::timeout(15)->withToken($this->accessToken())->acceptJson()->get($this->baseUrl() . $path);

        $rows = $response->json('data.data') ?? $response->json('data') ?? [];
        if (!is_array($rows)) {
            return [];
        }

        return collect($rows)
            ->map(fn($row) => ['id' => $row[$idKey] ?? null, 'name' => $row[$nameKey] ?? ''])
            ->filter(fn($row) => $row['id'] !== null)
            ->values()
            ->all();
    }

    protected function cleanPhone(string $phone): string
    {
        $first = trim(explode(',', strtr($phone, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]))[0] ?? $phone);
        $digits = preg_replace('/\D/', '', $first);

        return substr((string) preg_replace('/^88(?=01)/', '', (string) $digits), 0, 11);
    }

    protected function baseUrl(): string
    {
        return rtrim(
            (string) Setting::get('courier.pathao.base_url', 'https://api-hermes.pathao.com'),
            '/'
        );
    }
}
