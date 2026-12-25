@php
$vnd = fn (int $n) => number_format($n, 0, ',', '.').' đ';
$paid = $order->payments->firstWhere('status.value', 'succeeded');
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Phiếu bán hàng {{ $order->order_code }}</title>
    <style>
        * {
            font-family: 'DejaVu Sans', sans-serif;
        }

        body {
            font-size: 10px;
            color: #1b201c;
            margin: 0;
        }

        .head {
            border-bottom: 2px solid #0a5a36;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .store {
            font-size: 13px;
            font-weight: bold;
            color: #0a5a36;
        }

        h1 {
            font-size: 16px;
            text-align: center;
            margin: 10px 0 2px;
            letter-spacing: 1px;
        }

        .sub {
            text-align: center;
            font-size: 9px;
            color: #55605a;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta td {
            padding: 2px 0;
            vertical-align: top;
        }

        .items th {
            background: #dfedd0;
            text-align: left;
            padding: 5px 4px;
            font-size: 9px;
        }

        .items td {
            padding: 5px 4px;
            border-bottom: 1px solid #dee2c9;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .totals td {
            padding: 3px 4px;
        }

        .grand td {
            font-weight: bold;
            font-size: 12px;
            border-top: 1px solid #0a5a36;
        }

        .note {
            margin-top: 14px;
            padding: 6px 8px;
            border: 1px dashed #c8341a;
            font-size: 9px;
        }
    </style>
</head>

<body>
    <div class="head">
        <div class="store">{{ $store['name'] }}</div>
        <div>{{ $store['address'] }} · Điện thoại {{ $store['phone'] }}</div>
    </div>

    <h1>PHIẾU BÁN HÀNG</h1>
    <div class="sub">Phiếu bán hàng – không phải hóa đơn giá trị gia tăng</div>

    <table class="meta">
        <tr>
            <td width="28%">Mã đơn</td>
            <td><strong>{{ $order->order_code }}</strong></td>
        </tr>
        <tr>
            <td>Ngày đặt</td>
            <td>{{ $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Ngày giao</td>
            <td>{{ optional($order->delivery_completed_at)->timezone('Asia/Ho_Chi_Minh')?->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Người nhận</td>
            <td>{{ $order->recipient_name }} – {{ $order->recipient_phone }}</td>
        </tr>
        <tr>
            <td>Địa chỉ</td>
            <td>{{ $order->shipping_address }}</td>
        </tr>
        <tr>
            <td>Thanh toán</td>
            <td>{{ $order->payment_method->label() }}@if($paid) (mã giao dịch {{ $paid->transaction_code }})@endif</td>
        </tr>
    </table>

    <table class="items" style="margin-top:10px">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th class="num">Đơn giá</th>
                <th class="num">SL</th>
                <th class="num">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product_name }}<br><span style="color:#55605a">{{ $item->variant_label }} · {{ $item->sku }}</span></td>
                <td class="num">{{ $vnd($item->unit_price) }}</td>
                <td class="num">{{ $item->quantity }}</td>
                <td class="num">{{ $vnd($item->line_total) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top:6px">
        <tr>
            <td>Tiền hàng</td>
            <td class="num">{{ $vnd($order->subtotal) }}</td>
        </tr>
        <tr>
            <td>Phí vận chuyển</td>
            <td class="num">{{ $order->shipping_fee ? $vnd($order->shipping_fee) : 'Miễn phí' }}</td>
        </tr>
        <tr class="grand">
            <td>Tổng thanh toán</td>
            <td class="num">{{ $vnd($order->total_amount) }}</td>
        </tr>
    </table>

    <div class="note">
        Không phải hóa đơn giá trị gia tăng. Phiếu này xác nhận giao dịch mua hàng tại {{ $store['name'] }}, lập ngày {{ now()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}.
    </div>
</body>

</html>