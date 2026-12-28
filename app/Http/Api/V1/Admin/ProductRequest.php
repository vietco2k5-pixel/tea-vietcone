<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\Purpose;
use App\Domain\Catalog\Enums\Taste;
use App\Domain\Catalog\Enums\TeaType;
use App\Domain\Catalog\Traceability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'tên sản phẩm', 'tea_type' => 'loại chè', 'taste' => 'vị', 'status' => 'trạng thái', 'astringency' => 'độ chát', 'images' => 'ảnh sản phẩm'] + Traceability::attributes();
    }

    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'category_id' => [$req, 'integer', 'exists:categories,id'],
            'name' => [$req, 'string', 'max:191'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:191', 'regex:/^[a-z0-9-]+$/'],
            'tea_type' => [$req, Rule::enum(TeaType::class)],
            'origin' => ['sometimes', 'string', 'max:191'],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'taste' => [$req, Rule::enum(Taste::class)],
            'astringency' => ['sometimes', 'nullable', 'integer', 'between:1,5'],
            'purposes' => ['sometimes', 'array'],
            'purposes.*' => [Rule::enum(Purpose::class)],
            'brewing_guide' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'storage_guide' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => [$req, Rule::enum(ProductStatus::class)],
            'is_featured' => ['sometimes', 'boolean'],
            'images' => ['sometimes', 'array', 'max:12'],
            'images.*' => ['string', 'max:191'],
        ] + Traceability::rules();
    }
}
