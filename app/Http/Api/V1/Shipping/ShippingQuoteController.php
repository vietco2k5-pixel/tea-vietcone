<?php

namespace App\Http\Api\V1\Shipping;

use App\Domain\Shipping\ShippingCalculator;
use App\Support\Provinces;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShippingQuoteController
{
    public function __invoke(Request $request, ShippingCalculator $calc): JsonResponse
    {
        $d = $request->validate([
            'province_code' => ['required', 'string', Rule::in(Provinces::codes())],
            'subtotal' => ['required', 'integer', 'min:0'],
        ]);

        return response()->json(['data' => $calc->quote($d['province_code'], (int) $d['subtotal'])->toArray()]);
    }
}
