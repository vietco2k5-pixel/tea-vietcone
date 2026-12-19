<?php

namespace App\Domain\Delivery;

use App\Domain\Order\Order;

/** Vận chuyển mô phỏng khi chưa có tài khoản Viettel Post: mã vận đơn MP + mã đơn, trạng thái do admin bấm thử. */
class SimulatedCarrier implements CarrierGateway
{
    public function code(): string
    {
        return 'simulated';
    }

    public function createShipment(Order $o): array
    {
        return ['tracking_code' => 'MP'.$o->order_code, 'fee' => null, 'raw' => ['simulated' => true]];
    }
}
