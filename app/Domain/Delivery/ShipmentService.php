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
use Illuminate\Support\Facades\Cache;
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

        $lock = Cache::lock("handover:{$o->id}", 30);
        if (! $lock->get()) {
            throw new OrderActionRefused('Đơn đang được bàn giao, thử lại sau.', 'handover_in_progress', 409);
        }
        try {
            return $this->handoverLocked($o, $admin, $manualCode);
        } finally {
            $lock->release();
        }
    }

    private function handoverLocked(Order $o, User $admin, ?string $manualCode): Order
    {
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
    /**
     * @param  string|null  $rawDate  chuỗi ngày hãng gửi; dùng để nhận ra lần gửi lại khi ngày không đọc được (khi đó $at là thời điểm nhận).
     */
    public function applyEvent(string $trackingCode, string $statusCode, ?string $statusName, ?string $note, CarbonInterface $at, array $raw = [], ?string $rawDate = null): ?Shipment
    {
        $shipment = Shipment::query()->where('tracking_code', $trackingCode)->first();
        if (! $shipment) {
            Log::warning('viettelpost.unknown_tracking', ['tracking' => $trackingCode, 'status' => $statusCode]);

            return null;
        }
        $hash = hash('sha256', implode('|', [$trackingCode, $statusCode, $rawDate ?? $at->format('Y-m-d H:i:s'), (string) $note]));
        try {
            ShipmentEvent::query()->create([
                'shipment_id' => $shipment->id, 'status_code' => $statusCode, 'status_name' => $statusName,
                'note' => $note !== null ? mb_substr($note, 0, 500) : null, 'occurred_at' => $at, 'payload_hash' => $hash,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $shipment; // Hãng gửi lại cùng sự kiện: bỏ qua.
        }
        // Sự kiện đến muộn (thời điểm cũ hơn sự kiện đã có) chỉ được ghi vào hành trình, không kéo lùi trạng thái hiện tại.
        $newer = ShipmentEvent::query()->where('shipment_id', $shipment->id)->where('payload_hash', '!=', $hash)->where('occurred_at', '>', $at)->exists();
        if ($newer) {
            return $shipment->fresh();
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
