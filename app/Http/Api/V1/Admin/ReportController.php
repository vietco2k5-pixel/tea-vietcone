<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Reports\SalesReport;
use App\Support\CsvCell;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Thống kê theo khoảng ngày và xuất CSV (tối đa 366 ngày, mặc định 30 ngày gần nhất). */
class ReportController
{
    public function __construct(private readonly SalesReport $report) {}

    public function show(Request $r): JsonResponse
    {
        [$from, $to] = $this->range($r);

        return response()->json(['data' => $this->report->build($from, $to)]);
    }

    public function export(Request $r): StreamedResponse
    {
        [$from, $to] = $this->range($r);
        $data = $this->report->build($from, $to);
        $name = "bao-cao-{$data['from']}-{$data['to']}.csv";

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $row = fn (array $cells) => fputcsv($out, array_map(CsvCell::safe(...), $cells), escape: '');
            $row(["Báo cáo từ {$data['from']} đến {$data['to']}"]);
            $row(['Tổng doanh thu (đ)', $data['total_revenue']]);
            $row(['Số đơn hoàn thành', $data['completed_orders']]);
            $row([]);
            $row(['Ngày', 'Doanh thu (đ)']);
            foreach ($data['revenue_by_day'] as $d) {
                $row([$d['date'], $d['revenue']]);
            }
            $row([]);
            $row(['Danh mục', 'Tiền hàng (đ)', 'Số lượng']);
            foreach ($data['revenue_by_category'] as $c) {
                $row([$c['category'], $c['revenue'], $c['quantity']]);
            }
            $row([]);
            $row(['Phương thức thanh toán', 'Số đơn', 'Giá trị (đ)']);
            foreach ($data['orders_by_method'] as $m) {
                $row([$m['label'], $m['orders'], $m['amount']]);
            }
            $row([]);
            $row(['Đơn tạo trong kỳ', 'Đơn bị hủy', 'Tỷ lệ hủy (%)']);
            $row([$data['cancel_rate']['orders'], $data['cancel_rate']['cancelled'], round($data['cancel_rate']['rate'] * 100, 2)]);
            $row([]);
            $a = $data['advisor'];
            $row(['Trợ lý AI (khách đăng nhập)', 'Số hội thoại', 'Số câu trả lời', 'Tỷ lệ có AI (%)', 'Tỷ lệ theo luật (%)', 'Độ trễ trung bình (ms)', 'Số lần chặn/thay lời']);
            $row(['', $a['sessions'], $a['messages'], round($a['llm_share'] * 100, 2), round($a['rules_share'] * 100, 2), $a['avg_latency_ms'], $a['guarded_count']]);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function range(Request $r): array
    {
        $d = $r->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ], attributes: ['from' => 'ngày bắt đầu', 'to' => 'ngày kết thúc']);
        $to = isset($d['to']) ? CarbonImmutable::createFromFormat('Y-m-d', $d['to'])->startOfDay() : CarbonImmutable::today();
        $from = isset($d['from']) ? CarbonImmutable::createFromFormat('Y-m-d', $d['from'])->startOfDay() : $to->subDays(29);
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.']);
        }
        if ($from->diffInDays($to) + 1 > 366) {
            throw ValidationException::withMessages(['to' => 'Khoảng thống kê tối đa 366 ngày.']);
        }

        return [$from, $to];
    }
}
