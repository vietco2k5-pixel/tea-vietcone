<?php

namespace App\Console\Commands;

use App\Domain\Advisor\Evaluation\Evaluator;
use Illuminate\Console\Command;

/** Chạy 40 tình huống đánh giá trợ lý (spec mục 8.9), in bảng và ghi CSV cho chương 4 báo cáo. */
class AdvisorEvaluate extends Command
{
    protected $signature = 'advisor:evaluate {--mode=auto : auto (LLM nếu có khóa) hoặc rules} {--out= : Đường dẫn CSV, mặc định storage/app/advisor-eval.csv}';

    protected $description = 'Đánh giá trợ lý chọn chè trên 40 tình huống của ai_tests.json';

    public function handle(Evaluator $evaluator): int
    {
        $mode = (string) $this->option('mode');
        if (! in_array($mode, ['auto', 'rules'], true)) {
            $this->error('--mode chỉ nhận auto hoặc rules.');

            return self::INVALID;
        }
        $out = (string) ($this->option('out') ?: storage_path('app/advisor-eval.csv'));
        $results = $evaluator->run($mode);

        $this->table(['Mã', 'Chế độ', 'ms', 'Kết quả', 'Lý do', 'Trùng SKU'], array_map(fn ($r) => [
            $r['code'], $r['mode'], $r['latency_ms'], $r['pass'] ? 'Đạt' : 'Không đạt', $r['reason'], $r['overlap'],
        ], $results));

        if (! is_dir(dirname($out))) {
            mkdir(dirname($out), 0775, true);
        }
        $fh = fopen($out, 'w');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['ma', 'cau_hoi', 'che_do', 'do_tre_ms', 'dat', 'ly_do', 'trung_sku_mong_doi'], escape: '');
        foreach ($results as $r) {
            fputcsv($fh, [$r['code'], $r['prompt'], $r['mode'], $r['latency_ms'], $r['pass'] ? 'dat' : 'khong_dat', $r['reason'], $r['overlap']], escape: '');
        }
        fclose($fh);

        $passed = count(array_filter($results, fn ($r) => $r['pass']));
        $latencies = array_column($results, 'latency_ms');
        sort($latencies);
        $this->info(sprintf('Đạt %d/%d tình huống. Độ trễ trung vị %d ms, lớn nhất %d ms. CSV: %s',
            $passed, count($results), $latencies[intdiv(count($latencies), 2)] ?? 0, end($latencies) ?: 0, $out));

        return self::SUCCESS;
    }
}
