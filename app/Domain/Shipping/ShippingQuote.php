<?php

namespace App\Domain\Shipping;

/** Kết quả tính phí giao hàng cho một địa chỉ và một mức tiền hàng (BPM-20.2). */
final readonly class ShippingQuote
{
    public function __construct(
        public int $zoneId,
        public string $zoneName,
        public int $baseFee,
        public int $fee,
        public bool $codEnabled,
        public bool $freeShipping,
        public ?int $freeShippingRemaining,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'zone_id' => $this->zoneId, 'zone_name' => $this->zoneName, 'base_fee' => $this->baseFee, 'fee' => $this->fee,
            'cod_enabled' => $this->codEnabled, 'free_shipping' => $this->freeShipping, 'free_shipping_remaining' => $this->freeShippingRemaining,
        ];
    }
}
