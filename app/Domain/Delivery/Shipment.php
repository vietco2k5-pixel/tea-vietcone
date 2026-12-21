<?php

namespace App\Domain\Delivery;

use App\Domain\Order\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    public const LABELS = ['viettelpost' => 'Viettel Post', 'simulated' => 'Viettel Post (mô phỏng)', 'manual' => 'Nhập mã thủ công'];

    protected $fillable = ['order_id', 'carrier', 'tracking_code', 'status_code', 'status_name', 'fee', 'raw'];

    protected function casts(): array
    {
        return ['raw' => 'array', 'fee' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    /** @return array<string, mixed> */
    public function toPublicArray(): array
    {
        return [
            'carrier' => $this->carrier,
            'carrier_label' => self::LABELS[$this->carrier] ?? $this->carrier,
            'simulated' => $this->carrier === 'simulated',
            'sandbox' => $this->carrier === 'viettelpost' && ViettelPostGateway::sandbox(),
            'tracking_code' => $this->tracking_code,
            'status_code' => $this->status_code,
            'status_name' => $this->status_name,
            'events' => $this->events->map(fn (ShipmentEvent $e) => [
                'status_code' => $e->status_code, 'status_name' => $e->status_name, 'note' => $e->note,
                'occurred_at' => $e->occurred_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
