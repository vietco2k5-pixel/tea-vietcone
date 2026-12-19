<?php

namespace App\Domain\Shipping;

use Illuminate\Database\Eloquent\Model;

class ShippingZoneProvince extends Model
{
    public $timestamps = false;

    protected $fillable = ['shipping_zone_id', 'province_code'];
}
