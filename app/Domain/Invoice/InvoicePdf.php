<?php

namespace App\Domain\Invoice;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderActionRefused;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/** Phiếu bán hàng PDF (UC-25): chỉ đơn hoàn thành đã thanh toán, dữ liệu từ ảnh chụp đơn (PDF-03..PDF-07). */
class InvoicePdf
{
    public static function available(Order $o): bool
    {
        return $o->status === OrderStatus::Completed && $o->payment_status === PaymentStatus::Paid;
    }

    public function download(Order $o): Response
    {
        if (! self::available($o)) {
            throw new OrderActionRefused('Phiếu bán hàng chỉ xuất được cho đơn đã giao thành công và đã thanh toán đủ.', 'invoice_unavailable', 403);
        }
        $pdf = Pdf::loadView('pdf.invoice', ['order' => $o->loadMissing('items', 'payments'), 'store' => config('shop.store')])
            ->setPaper('a5')->setOption(['defaultFont' => 'DejaVu Sans']);

        return $pdf->download("phieu-ban-hang-{$o->order_code}.pdf");
    }
}
