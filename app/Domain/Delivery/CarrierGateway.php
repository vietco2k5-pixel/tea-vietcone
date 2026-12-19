<?php

namespace App\Domain\Delivery;

use App\Domain\Order\Order;

interface CarrierGateway
{
    /** Mã lưu trong shipments.carrier. */
    public function code(): string;

    /**
     * @return array{tracking_code: string, fee: ?int, raw: array<string, mixed>}
     *
     * @throws CarrierError
     */
    public function createShipment(Order $o): array;
}
