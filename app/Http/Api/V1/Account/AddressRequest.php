<?php

namespace App\Http\Api\V1\Account;

use App\Support\Provinces;
use App\Support\Rules\VietnamesePhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddressRequest extends FormRequest
{
    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'recipient_name' => [$req, 'string', 'max:100'],
            'phone' => [$req, 'string', new VietnamesePhone],
            'province_code' => [$req, 'string', Rule::in(Provinces::codes())],
            'ward' => [$req, 'string', 'max:100'],
            'street' => [$req, 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
