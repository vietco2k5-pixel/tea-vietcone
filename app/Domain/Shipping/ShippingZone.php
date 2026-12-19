<?php

namespace App\Domain\Shipping;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $fillable = ['name', 'shipping_fee', 'cod_enabled', 'is_active'];

    protected function casts(): array
    {
        return ['shipping_fee' => 'integer', 'cod_enabled' => 'boolean', 'is_active' => 'boolean'];
    }

    public function provinces(): HasMany
    {
        return $this->hasMany(ShippingZoneProvince::class);
    }
}
