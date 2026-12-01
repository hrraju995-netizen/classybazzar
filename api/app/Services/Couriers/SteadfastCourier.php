<?php

namespace App\Services\Couriers;

use App\Models\Order;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\Http;

/**
 * Steadfast Courier (portal.packzy.com).
 */
class SteadfastCourier
{
    public const NAME = 'steadfast';

    public function isConfigured(): bool
    {
        return filled(Setting::get('courier.steadfast.api_key'))
            && filled(Setting::get('courier.steadfast.secret_key'));
    }

    public function createConsignment(Order $order): CourierResult
    {
        if (! $this->isConfigured()) {
            throw new CourierException('Steadfast API credentials are not set. Add them under Site Settings -> Courier API.');
        }

        $phone = $this->cleanPhone((string) $order->phone);
        $address = trim((string) $order->address);
        if (mb_strlen($address) < 5) {
            $address = trim($address.', Dhaka, Bangladesh', ', ');
        }

        $response = Http::timeout(20)
            ->withHeaders($this->headers())
            ->acceptJson()
            ->post($this->baseUrl().'/create_order', [
                'invoice' => $order->order_number,
                'recipient_name' => $order->customer_name ?: 'Customer',
                'recipient_phone' => $phone,
                'recipient_address' => $address,
                'cod_amount' => $order->payment_status === 'paid'
                    ? 0
                    : Money::toTaka($order->total),
                'note' => $order->note ?? '',
            ]);

        if ($response->failed()) {
            throw new CourierException(
                'Steadfast rejected the request ('.$response->status().'): '.$response->body()
            );
        }

        $data = $response->json() ?? [];

        if (($data['status'] ?? null) !== 200) {
            $errors = isset($data['errors']) && is_array($data['errors'])
                ? ' '.json_encode($data['errors'], JSON_UNESCAPED_UNICODE)
                : '';
            throw new CourierException(($data['message'] ?? 'Steadfast returned an unexpected response.').$errors);
        }

        $consignment = $data['consignment'] ?? [];

        return new CourierResult(
            consignmentId: (string) ($consignment['consignment_id'] ?? ''),
            trackingCode: $consignment['tracking_code'] ?? (string) ($consignment['consignment_id'] ?? ''),
            raw: $data,
        );
    }

    /**
     * @return array{status: ?string, raw: array}
     */
    public function checkStatus(string $consignmentId): array
    {
        $response = Http::timeout(20)
            ->withHeaders($this->headers())
            ->acceptJson()
            ->get($this->baseUrl()."/status_by_cid/{$consignmentId}");

        $data = $response->json() ?? [];

        return [
            'status' => $data['delivery_status'] ?? null,
            'raw' => $data,
        ];
    }

    public function balance(): ?float
    {
        if (! $this->isConfigured()) {
            throw new CourierException('Enter Steadfast API Key and Secret Key first, then save settings.');
        }

        $response = Http::timeout(15)
            ->withHeaders($this->headers())
            ->acceptJson()
            ->get($this->baseUrl().'/get_balance');

        if ($response->failed() || ($response->json('status') ?? 200) !== 200) {
            throw new CourierException('Steadfast authentication failed ('.$response->status().'): '.$response->body());
        }

        $bal = $response->json('current_balance');

        return $bal !== null ? (float) $bal : null;
    }

    /**
     * Query Steadfast customer parcel delivery / cancellation history by phone number.
     *
     * @return array{configured: bool, ok: bool, total: int, delivered: int, cancelled: int, message?: string}
     */
    public function fraudCheck(string $phone): array
    {
        if (! $this->isConfigured()) {
            return [
                'configured' => false,
                'ok' => false,
                'total' => 0,
                'delivered' => 0,
                'cancelled' => 0,
                'message' => 'Steadfast API keys not configured in Courier API settings.',
            ];
        }

        $cleanPhone = $this->cleanPhone($phone);

        try {
            $response = Http::timeout(12)
                ->withHeaders($this->headers())
                ->acceptJson()
                ->get($this->baseUrl().'/fraud_check/'.$cleanPhone);

            if ($response->failed()) {
                return [
                    'configured' => true,
                    'ok' => false,
                    'total' => 0,
                    'delivered' => 0,
                    'cancelled' => 0,
                    'message' => 'HTTP '.$response->status(),
                ];
            }

            $json = $response->json() ?? [];
            $delivered = (int) ($json['total_delivered'] ?? $json['delivered'] ?? data_get($json, 'data.total_delivered', 0));
            $cancelled = (int) ($json['total_cancelled'] ?? $json['cancelled'] ?? data_get($json, 'data.total_cancelled', 0));
            $total = (int) ($json['total_parcels'] ?? $json['total'] ?? ($delivered + $cancelled));

            return [
                'configured' => true,
                'ok' => true,
                'total' => max($total, $delivered + $cancelled),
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

    protected function cleanPhone(string $phone): string
    {
        $first = trim(explode(',', strtr($phone, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]))[0] ?? $phone);
        $digits = preg_replace('/\D/', '', $first);

        return substr((string) preg_replace('/^88(?=01)/', '', (string) $digits), 0, 11);
    }

    /** @return array<string, string> */
    protected function headers(): array
    {
        return [
            'Api-Key' => trim((string) Setting::get('courier.steadfast.api_key')),
            'Secret-Key' => trim((string) Setting::get('courier.steadfast.secret_key')),
            'Content-Type' => 'application/json',
        ];
    }

    protected function baseUrl(): string
    {
        return rtrim(
            (string) Setting::get('courier.steadfast.base_url', 'https://portal.packzy.com/api/v1'),
            '/'
        );
    }
}
