<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-17')]
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->travelTo(now()->setDate(2026, 12, 20)->setTime(12, 0));
    }

    private function order(string $status, int $total, string $createdAt, ?string $completedAt = null, string $method = 'cod'): int
    {
        return DB::table('orders')->insertGetId([
            'order_code' => 'DH'.uniqid(), 'user_id' => $this->admin->id, 'status' => $status, 'payment_method' => $method, 'payment_status' => 'paid',
            'subtotal' => $total, 'shipping_fee' => 0, 'total_amount' => $total, 'recipient_name' => 'A', 'recipient_phone' => '0900000000',
            'shipping_address' => 'x', 'province_code' => '19', 'completed_at' => $completedAt, 'created_at' => $createdAt, 'updated_at' => $createdAt,
        ]);
    }

    public function test_report_counts_only_completed_revenue_in_range(): void
    {
        $this->order('completed', 100000, '2026-12-01 09:00:00', '2026-12-02 10:00:00');
        $this->order('completed', 50000, '2026-12-01 09:00:00', '2026-12-05 23:30:00', 'vietqr');
        $this->order('shipping', 70000, '2026-12-03 09:00:00');
        $this->order('cancelled', 30000, '2026-12-03 09:00:00');
        $this->order('completed', 999000, '2026-11-01 09:00:00', '2026-11-02 10:00:00');

        $r = $this->actingAs($this->admin)->getJson('/api/v1/admin/reports?from=2026-12-01&to=2026-12-10')->assertOk();
        $days = collect($r->json('data.revenue_by_day'))->keyBy('date');
        $this->assertCount(10, $days);
        $this->assertSame(100000, $days['2026-12-02']['revenue']);
        $this->assertSame(50000, $days['2026-12-05']['revenue']);
        $this->assertSame(0, $days['2026-12-03']['revenue']);
        $r->assertJsonPath('data.total_revenue', 150000)
            ->assertJsonPath('data.cancel_rate.cancelled', 1)
            ->assertJsonPath('data.cancel_rate.orders', 4)
            ->assertJsonPath('data.cancel_rate.rate', 0.25);
        $methods = collect($r->json('data.orders_by_method'))->keyBy('method');
        $this->assertSame(3, $methods['cod']['orders']);
        $this->assertSame(1, $methods['vietqr']['orders']);
        $this->assertSame(['sessions', 'messages', 'llm_share', 'rules_share', 'avg_latency_ms', 'guarded_count'], array_keys($r->json('data.advisor')));

        $this->actingAs($this->admin)->getJson('/api/v1/admin/reports')->assertOk()
            ->assertJsonPath('data.from', '2026-11-21')->assertJsonPath('data.to', '2026-12-20');
    }

    public function test_report_rejects_range_over_366_days(): void
    {
        $this->actingAs($this->admin)->getJson('/api/v1/admin/reports?from=2025-01-01&to=2026-12-01')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->actingAs($this->admin)->getJson('/api/v1/admin/reports?from=2026-12-10&to=2026-12-01')->assertUnprocessable();
        $this->actingAs($this->admin)->getJson('/api/v1/admin/reports?from=2025-12-20&to=2026-12-20')->assertOk();
    }

    public function test_csv_has_bom_and_vietnamese_headers(): void
    {
        $this->order('completed', 100000, '2026-12-01 09:00:00', '2026-12-02 10:00:00');
        $res = $this->actingAs($this->admin)->get('/api/v1/admin/reports/export.csv?from=2026-12-01&to=2026-12-03')->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('bao-cao-2026-12-01-2026-12-03.csv', $res->headers->get('Content-Disposition'));
        $body = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Ngày,"Doanh thu (đ)"', $body);
        $this->assertStringContainsString('2026-12-02,100000', $body);
        $this->assertStringContainsString('Phương thức thanh toán', $body);
        $this->actingAs(User::factory()->create())->get('/api/v1/admin/reports/export.csv')->assertForbidden();
    }
}
