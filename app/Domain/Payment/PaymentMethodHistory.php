<?php

namespace App\Domain\Payment;

use Illuminate\Database\Eloquent\Model;

class PaymentMethodHistory extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];
}
