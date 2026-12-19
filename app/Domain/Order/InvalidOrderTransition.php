<?php

namespace App\Domain\Order;

use App\Domain\Order\Enums\OrderStatus;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class InvalidOrderTransition extends RuntimeException
{
    public function __construct(public readonly OrderStatus $from, public readonly OrderStatus $to)
    {
        parent::__construct("Không thể chuyển đơn từ \"{$from->label()}\" sang \"{$to->label()}\".");
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => 'invalid_transition'], 422);
    }
}
