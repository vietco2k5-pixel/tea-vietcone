<?php

namespace App\Http\Controllers;

use App\Domain\Payment\Gateways\MomoGateway;
use App\Domain\Payment\Gateways\MomoResult;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/** Điểm nhận kết quả MoMo: IPN (server–server, có chữ ký) và trang quay về (không tin tham số trình duyệt). */
class MomoController
{
    public function __construct(private MomoGateway $momo, private PaymentService $payments) {}

    public function ipn(Request $request): Response
    {
        $body = $request->all();
        if (! $this->momo->verifyIpn($body)) {
            Log::warning('MoMo IPN sai chữ ký', ['orderId' => $body['orderId'] ?? null, 'ip' => $request->ip()]);

            return response('invalid signature', 400);
        }
        $p = Payment::query()->where('request_id', (string) $body['orderId'])->where('method', 'momo')->first();
        if (! $p) {
            Log::warning('MoMo IPN không khớp giao dịch nào', ['orderId' => $body['orderId']]);

            return response()->noContent();
        }

        $code = (int) $body['resultCode'];
        match (MomoResult::stateFor($code)) {
            'succeeded' => $this->payments->recordSuccess($p, (int) $body['amount'], (string) $body['transId'], $body),
            'failed' => $this->payments->recordFailure($p, MomoResult::failureStatus($code), $body),
            default => null,
        };

        return response()->noContent();
    }

    public function return(Request $request): RedirectResponse
    {
        $p = Payment::query()->with('order')->where('request_id', (string) $request->query('orderId'))->where('method', 'momo')->first();
        if (! $p) {
            return redirect('/tai-khoan/don-hang');
        }

        $r = $this->momo->query($p);
        if ($r->state === 'succeeded' && $r->transId !== null && $r->amount !== null) {
            $this->payments->recordSuccess($p, $r->amount, $r->transId, $r->raw);
        } elseif ($r->state === 'failed') {
            $this->payments->recordFailure($p, MomoResult::failureStatus($r->resultCode), $r->raw);
        }

        return redirect('/tai-khoan/don-hang/'.$p->order->order_code.'?thanh-toan=1');
    }
}
