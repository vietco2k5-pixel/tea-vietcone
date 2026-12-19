<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Enums\Packaging;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VariantRequest extends FormRequest
{
    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';
        $variantId = $this->route('variant')?->id;

        return [
            'sku' => [$req, 'string', 'max:40', 'regex:/^[A-Z0-9-]+$/', Rule::unique('product_variants', 'sku')->ignore($variantId)],
            'weight_g' => [$req, 'integer', 'min:1', 'max:100000'],
            'packaging' => [$req, Rule::enum(Packaging::class)],
            'price' => [$req, 'integer', 'min:1000', 'max:100000000'],
            'compare_at_price' => ['sometimes', 'nullable', 'integer', 'gt:price'],
            'status' => ['sometimes', 'in:active,inactive'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return ['sku.regex' => 'Mã SKU chỉ gồm chữ in hoa, số và dấu gạch ngang.'];
    }
}
