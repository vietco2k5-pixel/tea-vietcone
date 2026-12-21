<?php

namespace App\Domain\Order;

use App\Domain\Delivery\Shipment;
use App\Domain\Invoice\InvoicePdf;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Payment\Payment;
use App\Domain\Payment\Reconciliation;
use App\Domain\Payment\Refund;
use App\Domain\Payment\TransactionStatus;
use App\Domain\Returns\DeliveryFailure;
use App\Domain\Returns\ReturnRequest;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseFactory(OrderFactory::class)]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'integer',
            'shipping_fee' => 'integer',
            'total_amount' => 'integer',
            'payment_started_at' => 'datetime',
            'payment_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'delivery_completed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class)->orderBy('id');
    }

    /**
     * Khách còn gửi được yêu cầu hủy (CAN-01): trước khi cửa hàng xác nhận; đơn trả trước được hệ thống tự xác nhận khi nhận tiền
     * nên vẫn xin hủy được cho tới khi cửa hàng bắt đầu chuẩn bị hàng.
     */
    public function cancelRequestOpen(): bool
    {
        return in_array($this->status, [OrderStatus::PendingPayment, OrderStatus::PendingVerification, OrderStatus::PendingConfirmation], true)
            || ($this->status === OrderStatus::Confirmed && $this->payment_method->isOnline());
    }

    public function hasPendingCancellation(): bool
    {
        return $this->cancellationRequests()->where('status', 'pending')->exists();
    }

    public function deliveryFailures(): HasMany
    {
        return $this->hasMany(DeliveryFailure::class)->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->orderBy('id');
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(Reconciliation::class)->orderBy('id');
    }

    /** Có giao dịch còn khả năng nhận tiền, hoặc đã phát mã VietQR (PAY-07, PAY-08). */
    public function hasLivePayment(): bool
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        return $payments->contains(fn (Payment $p) => $p->method === PaymentMethod::VietQr
            || ($p->status !== TransactionStatus::Succeeded && $p->invalidated_at === null));
    }

    /** variant_id => số lượng, dùng cho InventoryService. @return array<int,int> */
    public function stockLines(): array
    {
        return $this->items->whereNotNull('variant_id')
            ->groupBy('variant_id')->map(fn ($g) => (int) $g->sum('quantity'))->all();
    }

    public function paymentExpired(): bool
    {
        return $this->payment_expires_at !== null && $this->payment_expires_at->isPast();
    }

    /** Các thao tác khách được phép trên đơn, để giao diện ẩn/hiện nút. @return array<string,bool> */
    public function abilities(): array
    {
        $s = $this->status;

        return [
            'cancel_request' => $this->cancelRequestOpen() && ! $this->hasPendingCancellation(),
            'change_method' => in_array($s, [OrderStatus::PendingPayment, OrderStatus::PendingConfirmation], true)
                && in_array($this->payment_status, [PaymentStatus::Unpaid, PaymentStatus::Pending], true)
                && ! $this->paymentExpired() && ! $this->hasLivePayment(),
            'pay' => $s === OrderStatus::PendingPayment && $this->payment_method->isOnline() && ! $this->paymentExpired(),
            'return_request' => $s === OrderStatus::Completed
                && ! ReturnRequest::query()->where('order_id', $this->id)->whereIn('status', ['pending', 'approved'])->exists(),
            'return_any_reason' => $s === OrderStatus::Completed
                && ($this->delivery_completed_at ?? $this->completed_at)?->gt(now()->subHours(72)) === true,
            'invoice' => InvoicePdf::available($this),
        ];
    }
}
