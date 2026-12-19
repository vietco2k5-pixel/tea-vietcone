<?php

namespace App\Domain\Shipping;

use App\Domain\Settings\Setting;

/** Tính phí giao hàng theo cấu hình của quản trị viên (SHP-02..07). Ngưỡng miễn phí xét trên tiền hàng chưa gồm phí. */
class ShippingCalculator
{
    public function quote(string $provinceCode, int $subtotal): ShippingQuote
    {
        $zone = ShippingZone::query()->where('is_active', true)
            ->whereHas('provinces', fn ($q) => $q->where('province_code', $provinceCode))
            ->first();
        if (! $zone) {
            throw new UnsupportedShippingArea;
        }

        $enabled = (bool) Setting::get('free_shipping_enabled', false);
        $threshold = (int) Setting::get('free_shipping_threshold', 0);
        $free = $enabled && $threshold > 0 && $subtotal >= $threshold;

        return new ShippingQuote(
            zoneId: $zone->id,
            zoneName: $zone->name,
            baseFee: $zone->shipping_fee,
            fee: $free ? 0 : $zone->shipping_fee,
            codEnabled: $zone->cod_enabled,
            freeShipping: $free,
            freeShippingRemaining: $enabled && $threshold > 0 && ! $free ? $threshold - $subtotal : null,
        );
    }
}
