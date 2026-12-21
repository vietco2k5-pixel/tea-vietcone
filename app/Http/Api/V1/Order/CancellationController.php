<?php

namespace App\Http\Api\V1\Order;

use App\Domain\Order\CancellationService;
use App\Domain\Order\CancelReason;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Payment\Banks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Khách gửi yêu cầu hủy đơn (UC-09): chọn lý do cố định, "Khác" thì nhập; đơn đã trả tiền thì khai tài khoản nhận hoàn. */
class CancellationController
{
    public function options(): JsonResponse
    {
        return response()->json(['data' => ['reasons' => CancelReason::options(), 'banks' => Banks::options()]]);
    }

    public function store(Request $request, string $code, CancellationService $svc): JsonResponse
    {
        $order = OrderController::ownOrFail($request, $code);
        $paid = $order->payment_status === PaymentStatus::Paid;
        $d = $request->validate([
            'reason_code' => ['required', Rule::in(array_keys(CancelReason::ALL))],
            'reason_note' => ['nullable', 'required_if:reason_code,'.CancelReason::OTHER, 'string', 'min:5', 'max:500'],
            'refund_bank' => [Rule::requiredIf($paid), 'nullable', Rule::in(array_keys(Banks::ALL))],
            'refund_account_no' => [Rule::requiredIf($paid), 'nullable', 'regex:/^[0-9]{6,20}$/'],
            'refund_account_name' => [Rule::requiredIf($paid), 'nullable', 'string', 'max:100'],
        ], [
            'reason_note.required_if' => 'Vui lòng nhập lý do hủy khi chọn "Khác".',
            'refund_account_no.regex' => 'Số tài khoản chỉ gồm 6–20 chữ số.',
        ], [
            'reason_code' => 'lý do hủy', 'reason_note' => 'lý do khác', 'refund_bank' => 'ngân hàng nhận hoàn tiền',
            'refund_account_no' => 'số tài khoản nhận hoàn tiền', 'refund_account_name' => 'tên chủ tài khoản',
        ]);
        $refund = $paid ? ['refund_bank' => $d['refund_bank'], 'refund_account_no' => $d['refund_account_no'],
            'refund_account_name' => mb_strtoupper(trim($d['refund_account_name']))] : [];
        $r = $svc->request($order, $request->user(), CancelReason::text($d['reason_code'], $d['reason_note'] ?? null), $d['reason_code'], $refund);

        return response()->json(['data' => ['id' => $r->id, 'status' => $r->status, 'reason' => $r->reason]], 201);
    }
}
