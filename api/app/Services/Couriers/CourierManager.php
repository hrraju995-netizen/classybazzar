<?php

namespace App\Services\Couriers;

use App\Models\Order;
use App\Services\OrderService;

class CourierManager
{
    public function __construct(
        protected SteadfastCourier $steadfast,
        protected PathaoCourier $pathao,
        protected OrderService $orders,
    ) {}

    /** @return array<string, string> */
    public function available(): array
    {
        $options = [];

        if ($this->steadfast->isConfigured()) {
            $options[SteadfastCourier::NAME] = 'Steadfast';
        }

        if ($this->pathao->isConfigured()) {
            $options[PathaoCourier::NAME] = 'Pathao';
        }

        return $options;
    }

    public function steadfast(): SteadfastCourier
    {
        return $this->steadfast;
    }

    public function pathao(): PathaoCourier
    {
        return $this->pathao;
    }

    public function driver(string $name): SteadfastCourier|PathaoCourier
    {
        return match ($name) {
            SteadfastCourier::NAME => $this->steadfast,
            PathaoCourier::NAME => $this->pathao,
            default => throw new CourierException("Unknown courier [{$name}]."),
        };
    }

    /**
     * Pushes the order to the courier and records the consignment on it.
     *
     * @param  array{city_id?: int|null, zone_id?: int|null, delivery_type?: int|null, weight?: float|null}  $options
     */
    public function send(Order $order, string $courier, array $options = []): CourierResult
    {
        if (filled($order->courier_consignment_id)) {
            throw new CourierException(
                "This order was already sent to {$order->courier} (consignment {$order->courier_consignment_id})."
            );
        }

        $result = $courier === PathaoCourier::NAME
            ? $this->pathao->createConsignment(
                $order,
                isset($options['city_id']) && $options['city_id'] !== '' ? (int) $options['city_id'] : null,
                isset($options['zone_id']) && $options['zone_id'] !== '' ? (int) $options['zone_id'] : null,
                isset($options['delivery_type']) && $options['delivery_type'] !== '' ? (int) $options['delivery_type'] : null,
                isset($options['weight']) && $options['weight'] !== '' ? (float) $options['weight'] : null,
            )
            : $this->steadfast->createConsignment($order);

        $order->update([
            'courier' => $courier,
            'courier_consignment_id' => $result->consignmentId,
            'courier_response' => $result->raw,
            'carrier' => $courier === PathaoCourier::NAME ? 'Pathao' : 'Steadfast',
            'tracking_code' => $result->trackingCode,
        ]);

        if (in_array($order->status, ['pending', 'confirmed', 'processing'], true)) {
            $this->orders->updateStatus(
                $order->fresh(['items', 'events']),
                'in_transit',
                'Handed over to '.($courier === PathaoCourier::NAME ? 'Pathao' : 'Steadfast'),
            );
        }

        return $result;
    }

    /**
     * Combined Fraud / Delivery Success Rate check across Store History, Steadfast & Pathao.
     *
     * @return array<string, mixed>
     */
    public function fraudReport(string $phone): array
    {
        $cleanPhone = preg_replace('/\D/', '', $phone);
        $cleanPhone = preg_replace('/^88(?=01)/', '', (string) $cleanPhone);

        $storeOrders = Order::query()->where('phone', $cleanPhone)->get(['status']);
        $storeDelivered = $storeOrders->where('status', 'delivered')->count();
        $storeCancelled = $storeOrders->whereIn('status', ['cancelled', 'returned'])->count();
        $storeTotal = $storeOrders->count();

        $steadfast = $this->steadfast->fraudCheck($cleanPhone);
        $pathao = $this->pathao->fraudCheck($cleanPhone);

        $combinedDelivered = $storeDelivered + ($steadfast['delivered'] ?? 0) + ($pathao['delivered'] ?? 0);
        $combinedCancelled = $storeCancelled + ($steadfast['cancelled'] ?? 0) + ($pathao['cancelled'] ?? 0);
        $combinedCompleted = $combinedDelivered + $combinedCancelled;
        $combinedTotal = $storeTotal + ($steadfast['total'] ?? 0) + ($pathao['total'] ?? 0);

        $successRate = $combinedCompleted > 0
            ? round(($combinedDelivered / $combinedCompleted) * 100, 1)
            : null;

        $risk = match (true) {
            $successRate === null => ['label' => 'New Customer (No Completed Courier History)', 'color' => '#64748b'],
            $successRate >= 80 => ['label' => 'Safe / Low Risk ✅', 'color' => '#16a34a'],
            $successRate >= 55 => ['label' => 'Moderate Risk — Verify by Call ⚠️', 'color' => '#d97706'],
            default => ['label' => 'High Fraud / Return Risk 🚨', 'color' => '#dc2626'],
        };

        return [
            'phone' => $cleanPhone,
            'store' => [
                'total' => $storeTotal,
                'delivered' => $storeDelivered,
                'cancelled' => $storeCancelled,
            ],
            'steadfast' => $steadfast,
            'pathao' => $pathao,
            'summary' => [
                'total' => $combinedTotal,
                'delivered' => $combinedDelivered,
                'cancelled' => $combinedCancelled,
                'success_rate' => $successRate,
                'risk_label' => $risk['label'],
                'risk_color' => $risk['color'],
            ],
        ];
    }
}
