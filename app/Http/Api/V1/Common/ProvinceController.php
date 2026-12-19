<?php

namespace App\Http\Api\V1\Common;

use App\Support\Provinces;
use Illuminate\Http\JsonResponse;

class ProvinceController
{
    public function __invoke(): JsonResponse
    {
        $data = collect(Provinces::all())->map(fn ($name, $code) => ['code' => (string) $code, 'name' => $name])->values();

        return response()->json(['data' => $data])->setPublic()->setMaxAge(86400);
    }
}
