<?php

namespace App\Domain\Order;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Thao tác trên đơn bị từ chối vì quy tắc nghiệp vụ, kèm mã để giao diện hiển thị đúng (422). */
class OrderActionRefused extends RuntimeException
{
    public function __construct(string $message, public readonly string $reason, public readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->reason], $this->status);
    }
}
