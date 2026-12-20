<?php

namespace App\Console\Commands;

use App\Domain\Payment\Trial\TrialScenario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** 24 giao dịch thanh toán thử nghiệm (12 kịch bản × 2 lần) cho chương 4. Không để lại dữ liệu: mọi thay đổi bị rollback. */
class PaymentsTrial extends Command
{
    protected $signature = 'payments:trial {--out=bao-cao/so-lieu/thanh-toan.csv} {--force : Cho phép chạy khi APP_ENV=production}';

    protected $description = 'Chạy 24 giao dịch thanh toán thử nghiệm đủ các trạng thái, ghi kết quả ra CSV';

    public function handle(TrialScenario $trial): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Đang ở môi trường production. Thêm --force nếu chắc chắn muốn chạy (dữ liệu vẫn được rollback).');

            return self::FAILURE;
        }

        $started = now();
        DB::beginTransaction();
        try {
            $rows = $trial->run();
        } finally {
            DB::rollBack();
        }

        $out = (string) $this->option('out');
        @mkdir(dirname($out), 0777, true);
        $f = fopen($out, 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, array_keys($rows[0]), escape: '');
        foreach ($rows as $r) {
            fputcsv($f, $r, escape: '');
        }
        fclose($f);

        $errors = count(array_filter($rows, fn ($r) => $r['loi'] !== ''));
        $this->table(['STT', 'Kịch bản', 'Đơn', 'Thanh toán', 'GD thành công', 'Đối soát', 'Lỗi'],
            array_map(fn ($r) => [$r['stt'], $r['kich_ban'], $r['trang_thai_cuoi_don'], $r['trang_thai_thanh_toan'], $r['so_giao_dich_thanh_cong'], $r['ho_so_doi_soat'], $r['loi']], $rows));
        $this->info(sprintf('%d giao dịch, %d lỗi. SePay: webhook mô phỏng qua route thật. Bắt đầu %s, CSDL %s. CSV: %s',
            count($rows), $errors, $started->format('d/m/Y H:i'), DB::connection()->getDriverName(), $out));

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
