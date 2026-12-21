<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Order\OrderTestHelpers;
use Tests\TestCase;

/** Lệnh 24 giao dịch thanh toán thử nghiệm cho chương 4 (spec mục 10). */
#[Group('FR-08')]
#[Group('FR-18')]
#[Group('FR-26')]
class PaymentsTrialTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private string $csv;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seedShipping();
        $this->stockedVariant(5);
        $this->csv = sys_get_temp_dir().'/trial-'.uniqid().'.csv';
    }

    protected function tearDown(): void
    {
        @unlink($this->csv);
        parent::tearDown();
    }

    /** @return list<array<string,string>> */
    private function rows(): array
    {
        $lines = array_map(fn ($l) => str_getcsv($l, escape: ''), file($this->csv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $head = array_map(fn ($h) => ltrim($h, "\u{FEFF}"), array_shift($lines));

        return array_map(fn ($l) => array_combine($head, $l), $lines);
    }

    public function test_trial_covers_all_scenarios(): void
    {
        $this->artisan('payments:trial', ['--out' => $this->csv])->assertExitCode(0);
        $rows = $this->rows();
        $this->assertCount(24, $rows);
        $this->assertCount(12, array_unique(array_column($rows, 'kich_ban')));
        $this->assertSame(range(1, 24), array_map('intval', array_column($rows, 'stt')));

        $by = fn (string $k) => array_values(array_filter($rows, fn ($r) => $r['kich_ban'] === $k));
        foreach ($rows as $r) {
            $this->assertSame('', $r['loi'], $r['kich_ban'].': '.$r['loi']);
        }
        $this->assertSame('completed', $by('cod_giao_thanh_cong')[0]['trang_thai_cuoi_don']);
        $this->assertSame('paid', $by('cod_giao_thanh_cong')[0]['trang_thai_thanh_toan']);
        $this->assertSame('returned', $by('cod_giao_that_bai_hoan_kho')[0]['trang_thai_cuoi_don']);
        $this->assertSame('pending_confirmation', $by('sepay_webhook_thanh_cong')[0]['trang_thai_cuoi_don']);
        $this->assertSame('có', $by('sepay_webhook_thanh_cong')[0]['qua_webhook']);
        $this->assertSame('pending_verification', $by('sepay_webhook_thieu_tien')[0]['trang_thai_cuoi_don']);
        $this->assertSame('1', $by('sepay_webhook_thieu_tien')[0]['ho_so_doi_soat']);
        $this->assertSame('1', $by('sepay_webhook_gui_trung')[0]['so_giao_dich_thanh_cong']);
        $this->assertSame('pending_payment', $by('sepay_webhook_sai_api_key')[0]['trang_thai_cuoi_don']);
        $this->assertStringContainsString('HTTP 401', $by('sepay_webhook_sai_api_key')[0]['ghi_chu']);
        $this->assertSame('pending_verification', $by('sepay_qua_han_chua_co_tien')[0]['trang_thai_cuoi_don']);
        $this->assertSame('pending_verification', $by('sepay_qua_han_chua_co_tien')[0]['trang_thai_thanh_toan']);
        $this->assertSame('pending_confirmation', $by('sepay_admin_xac_nhan_thu_cong')[0]['trang_thai_cuoi_don']);
        $this->assertSame('cancelled', $by('sepay_qua_han_chua_phat_ma')[0]['trang_thai_cuoi_don']);
        $this->assertSame('1', $by('sepay_tien_den_sau_huy')[0]['yeu_cau_hoan_tien']);
        $this->assertSame('cod', $by('doi_qr_sang_cod')[0]['phuong_thuc']);
        $this->assertSame('cancelled', $by('huy_truoc_xac_nhan')[0]['trang_thai_cuoi_don']);
    }

    public function test_trial_is_rerunnable_and_isolated(): void
    {
        $real = $this->placedOrder('cod');
        $before = Order::query()->count();
        $this->artisan('payments:trial', ['--out' => $this->csv])->assertExitCode(0);
        $this->artisan('payments:trial', ['--out' => $this->csv])->assertExitCode(0);
        $this->assertCount(24, $this->rows());
        $this->assertSame($before, Order::query()->count());
        $this->assertSame('pending_confirmation', $real->fresh()->status->value);
        $this->assertDatabaseMissing('users', ['email' => 'trial.1@example.invalid']);
    }

    public function test_refuses_production_without_force(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('payments:trial', ['--out' => $this->csv])->assertExitCode(1);
        $this->assertFileDoesNotExist($this->csv);
    }
}
