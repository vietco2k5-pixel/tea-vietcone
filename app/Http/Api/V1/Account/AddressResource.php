<?php

namespace App\Http\Api\V1\Account;

use App\Domain\Account\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Address */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'province_code' => $this->province_code,
            'province_name' => $this->province_name,
            'ward' => $this->ward,
            'street' => $this->street,
            'full_address' => $this->fullText(),
            'is_default' => $this->is_default,
        ];
    }
}
