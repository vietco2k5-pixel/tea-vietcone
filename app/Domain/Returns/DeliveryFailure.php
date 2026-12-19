<?php

namespace App\Domain\Returns;

use Illuminate\Database\Eloquent\Model;

/** Một lần giao không thành công và quyết định sau đó: giao lại hoặc hoàn về kho (RET-01..RET-04). */
class DeliveryFailure extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];
}
