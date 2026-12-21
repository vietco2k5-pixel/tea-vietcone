<?php

namespace App\Http\Api\V1\Advisor;

use App\Domain\Ai\Actions\ActionGate;
use App\Domain\Ai\Actions\ActionPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Khách xem, xác nhận hoặc bỏ đề xuất của trợ lý (cổng ghi 1). Đề xuất của người khác trả 404. */
class AdvisorActionController
{
    public function __construct(private readonly ActionGate $gate) {}

    public function show(Request $r, int $id): JsonResponse
    {
        return response()->json(['data' => ActionPresenter::card($this->gate->own($r->user(), $id))]);
    }

    public function confirm(Request $r, int $id): JsonResponse
    {
        $a = $this->gate->confirm($this->gate->own($r->user(), $id), $r->user());

        return response()->json(['data' => ActionPresenter::card($a)]);
    }

    public function dismiss(Request $r, int $id): JsonResponse
    {
        return response()->json(['data' => ActionPresenter::card($this->gate->dismiss($this->gate->own($r->user(), $id)))]);
    }
}
