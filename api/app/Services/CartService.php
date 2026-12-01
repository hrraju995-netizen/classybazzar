<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Validation\ValidationException;

/**
 * Prices a cart entirely from database values.
 *
 * The client never gets to decide what anything costs — it only sends
 * product ids and quantities. This is the single defence against a
 * tampered localStorage cart being checked out at an attacker's price.
 */
class CartService
{
    /**
     * @param  array<int, array{id: int, quantity: int, variant_id?: int|null}>  $items
     * @return array<string, mixed>
     */
    public function price(array $items, string $shippingArea = 'inside', ?string $couponCode = null): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);
            $variantId = isset($item['variant_id']) ? (int) $item['variant_id'] : null;
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $key = $id.':'.($variantId ?: 0);

            // Different variations stay as separate cart lines.
            $quantities[$key] ??= ['product_id' => $id, 'variant_id' => $variantId, 'quantity' => 0];
            $quantities[$key]['quantity'] += $qty;
        }

        $products = Product::query()
            ->with(['category', 'variants' => fn ($query) => $query->active()])
            ->whereIn('id', collect($quantities)->pluck('product_id')->unique())
            ->get()
            ->keyBy('id');

        $lines = [];
        $issues = [];
        $subtotal = 0;

        foreach ($quantities as $item) {
            $id = $item['product_id'];
            $quantity = $item['quantity'];
            $product = $products->get($id);

            if (! $product || ! $product->is_active) {
                $issues[] = [
                    'productId' => $id,
                    'type' => 'unavailable',
                    'message' => 'This product is no longer available.',
                ];

                continue;
            }

            $variant = null;
            if ($product->isVariable()) {
                $variant = $product->variants->firstWhere('id', $item['variant_id']);

                if (! $variant) {
                    $issues[] = [
                        'productId' => $id,
                        'variantId' => $item['variant_id'],
                        'type' => 'variation_required',
                        'message' => "Choose an available variation of {$product->title}.",
                    ];

                    continue;
                }
            }

            $stock = $variant?->stock ?? $product->stock;

            if ($stock < 1) {
                $issues[] = [
                    'productId' => $id,
                    'variantId' => $variant?->id,
                    'type' => 'out_of_stock',
                    'message' => ($variant ? "{$product->title} ({$variant->name})" : $product->title).' is out of stock.',
                ];

                continue;
            }

            if ($stock < $quantity) {
                $issues[] = [
                    'productId' => $id,
                    'variantId' => $variant?->id,
                    'type' => 'insufficient_stock',
                    'available' => $stock,
                    'message' => "Only {$stock} unit(s) of {$product->title}".($variant ? " ({$variant->name})" : '').' left.',
                ];
                $quantity = $stock;
            }

            $retailUnitPrice = $variant?->discountedPrice() ?? $product->discountedPrice();
            $isWholesale = $product->usesWholesalePrice($quantity, $variant);
            $unitPrice = $product->priceForQuantity($quantity, $variant);
            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;

            $lines[] = [
                'product' => $product,
                'variant' => $variant,
                'quantity' => $quantity,
                'unitPrice' => $unitPrice,
                'retailUnitPrice' => $retailUnitPrice,
                'pricingType' => $isWholesale ? 'wholesale' : 'retail',
                'lineTotal' => $lineTotal,
            ];
        }

        $shipping = $this->shippingCharge($shippingArea, $subtotal);
        [$discount, $coupon] = $this->resolveCoupon($couponCode, $subtotal);

        return [
            'lines' => $lines,
            'issues' => $issues,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'discount' => $discount,
            'coupon' => $coupon,
            'total' => max(0, $subtotal + $shipping - $discount),
        ];
    }

    /**
     * Return all configured shipping methods (in poisha), falling back to Inside / Outside Dhaka.
     *
     * @return array<int, array{id: string, name: string, charge: int, estimated_days: string, enabled: bool}>
     */
    public static function shippingMethods(): array
    {
        $raw = Setting::get('shipping.methods');
        if (is_array($raw) && count($raw) > 0) {
            $methods = [];
            foreach ($raw as $idx => $m) {
                if (! is_array($m) || ($m['enabled'] ?? true) === false) {
                    continue;
                }
                $id = trim((string) ($m['id'] ?? ''));
                $name = trim((string) ($m['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                if ($id === '') {
                    $id = \Illuminate\Support\Str::slug($name) ?: 'zone-'.($idx + 1);
                }
                $methods[] = [
                    'id' => $id,
                    'name' => $name,
                    'charge' => max(0, (int) ($m['charge'] ?? 0)), // stored in poisha
                    'estimated_days' => trim((string) ($m['estimated_days'] ?? '2-4 Days')),
                    'enabled' => true,
                ];
            }
            if ($methods !== []) {
                return $methods;
            }
        }

        return [
            [
                'id' => 'inside',
                'name' => 'Inside Dhaka',
                'charge' => (int) Setting::get('shipping.inside_dhaka', 7000),
                'estimated_days' => '1-2 Days',
                'enabled' => true,
            ],
            [
                'id' => 'outside',
                'name' => 'Outside Dhaka',
                'charge' => (int) Setting::get('shipping.outside_dhaka', 13000),
                'estimated_days' => '3-5 Days',
                'enabled' => true,
            ],
        ];
    }

    public static function shippingAreaLabel(?string $area): string
    {
        if (blank($area)) {
            return 'Standard Delivery';
        }
        foreach (self::shippingMethods() as $m) {
            if ($m['id'] === $area || mb_strtolower($m['name']) === mb_strtolower($area)) {
                return $m['name'];
            }
        }

        return match ($area) {
            'inside' => 'Inside Dhaka',
            'outside' => 'Outside Dhaka',
            default => \Illuminate\Support\Str::headline($area),
        };
    }

    public function shippingCharge(string $area, int $subtotal): int
    {
        $freeThreshold = (int) Setting::get('shipping.free_above', 0);

        if ($freeThreshold > 0 && $subtotal >= $freeThreshold) {
            return 0;
        }

        $methods = self::shippingMethods();
        foreach ($methods as $m) {
            if ($m['id'] === $area || mb_strtolower($m['name']) === mb_strtolower($area)) {
                return $m['charge'];
            }
        }

        if ($area === 'outside') {
            return (int) Setting::get('shipping.outside_dhaka', 13000);
        }
        if ($area === 'inside') {
            return (int) Setting::get('shipping.inside_dhaka', 7000);
        }

        return $methods[0]['charge'] ?? (int) Setting::get('shipping.inside_dhaka', 7000);
    }

    /**
     * @return array{0: int, 1: ?Coupon}
     */
    protected function resolveCoupon(?string $code, int $subtotal): array
    {
        if (blank($code)) {
            return [0, null];
        }

        $coupon = Coupon::query()->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])->first();

        if (! $coupon || ! $coupon->isRedeemable($subtotal)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon is invalid or has expired.',
            ]);
        }

        return [$coupon->discountFor($subtotal), $coupon];
    }
}
