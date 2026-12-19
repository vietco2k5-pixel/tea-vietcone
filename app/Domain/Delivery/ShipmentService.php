<?php

namespace App\Domain\Delivery;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\InvalidOrderTransition;
use App\Domain\Order\Order;
use App\Domain\Order\OrderActionRefused;
use App\Domain\Order\OrderFulfillment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/** Bàn giao vận chuyển (tạo vận đơn) và nhận trạng thái từ hãng (BPM-12). */
class ShipmentService
{
    public function __construct(private readonly OrderFulfillment $fulfillment) {}

    public function gateway(): CarrierGateway
    {
        return ViettelPostGateway::configured() ? app(ViettelPostGateway::class) : app(SimulatedCarrier::class);
    }

    /**
     * Tạo vận đơn rồi chuyển đơn sang "đang giao". Gọi hãng trước khi khóa đơn; lỗi thì đơn giữ nguyên trạng thái.
     *
     * @throws OrderActionRefused
     */
    public function handover(Order $o, User $admin, ?string $manualCode): Order
    {
        if ($o->status !== OrderStatus::Processing) {
            throw new InvalidOrderTransition($o->status, OrderStatus::Shipping);
        }

        $shipment = Shipment::query()->where('order_id', $o->id)->first();
        if (! $shipment) {
            if ($manualCode !== null && $manualCode !== '') {
                $created = ['tracking_code' => $manualCode, 'fee' => null, 'raw' => []];
                $carrier = 'manual';
            } else {
                $gateway = $this->gateway();
                try {
                    $created = $gateway->createShipment($o);
                } catch (CarrierError $e) {
                    throw new OrderActionRefused($e->getMessage().'. Bạn có thể thử lại hoặc nhập mã vận đơn thủ công.', 'carrier_error');
                }
                $carrier = $gateway->code();
            }
            try {
                $shipment = Shipment::query()->create(['order_id' => $o->id, 'carrier' => $carrier] + $created);
            } catch (UniqueConstraintViolationException) {
                throw new OrderActionRefused('Mã vận đơn đã được dùng cho đơn khác hoặc đơn đã có vận đơn.', 'tracking_taken');
            }
        }

        return $this->fulfillment->ship($o, $admin, $shipment->tracking_code);
    }

    /** Ghi một sự kiện hành trình (mỗi nội dung đúng một lần) và cập nhật đơn nếu mã trạng thái có ý nghĩa với đơn. */
    public function applyEvent(string $trackingCode, string $statusCode, ?string $statusName, ?string $note, CarbonInterface $at, array $raw = []): ?Shipment
    {
        $shipment = Shipment::query()->where('tracking_code', $trackingCode)->first();
        if (! $shipment) {
            Log::warning('viettelpost.unknown_tracking', ['tracking' => $trackingCode, 'status' => $statusCode]);

            return null;
        }
        $hash = hash('sha256', implode('|', [$trackingCode, $statusCode, $at->format('Y-m-d H:i:s'), (string) $note]));
        try {
            ShipmentEvent::query()->create([
                'shipment_id' => $shipment->id, 'status_code' => $statusCode, 'status_name' => $statusName,
                'note' => $note !== null ? mb_substr($note, 0, 500) : null, 'occurred_at' => $at, 'payload_hash' => $hash,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $shipment; // Hãng gửi lại cùng sự kiện: bỏ qua.
        }
        $shipment->update(['status_code' => $statusCode, 'status_name' => $statusName]);

        $action = config("viettelpost.status_map.{$statusCode}");
        $order = $shipment->order;
        try {
            match ($action) {
                'deliver' => $this->carrierDelivered($order),
                'delivery_failed' => $this->fulfillment->deliveryFailed($order, null, $statusName ?: "Hãng báo giao không thành công (mã {$statusCode})"),
                default => null,
            };
        } catch (InvalidOrderTransition $e) {
            Log::info('viettelpost.status_not_applicable', ['order' => $order->order_code, 'status' => $statusCode, 'reason' => $e->getMessage()]);
        }

        return $shipment->fresh();
    }

    /** Hãng báo đã giao sau một lần báo thất bại: hãng đã tự giao lại, nên ghi giao lại rồi hoàn thành. */
    private function carrierDelivered(Order $order): void
    {
        if ($order->fresh()->status === OrderStatus::DeliveryFailed) {
            $this->fulfillment->redeliver($order, null);
        }
        $this->fulfillment->deliver($order, null);
    }
}
