<?php

namespace App\Domain\Delivery;

use Illuminate\Database\Eloquent\Model;

class ShipmentEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['shipment_id', 'status_code', 'status_name', 'note', 'occurred_at', 'payload_hash'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
