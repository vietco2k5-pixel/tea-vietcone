<?php

namespace Tests\Feature\Seed;

use App\Domain\Inventory\StockLevel;
use App\Domain\Inventory\StockMovement;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use App\Domain\Payment\Reconciliation;
use App\Domain\Payment\Refund;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Dữ liệu mẫu 100 đơn (PI 4.2) đi qua đúng nghiệp vụ, không chèn thẳng bảng. */
class OrderSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests(); // seeder không được gọi mạng (MoMo, VietQR)
        Notification::fake();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_creates_100_orders_covering_all_11_statuses(): void
    {
        $this->assertSame(100, Order::query()->where('idempotency_key', 'like', 'seed-%')->count());
        $statuses = Order::query()->distinct()->pluck('status')->map(fn ($s) => $s instanceof OrderStatus ? $s->value : $s)->sort()->values()->all();
        $all = collect(OrderStatus::cases())->map->value->sort()->values()->all();
        $this->assertSame($all, $statuses);

        // Đơn đi qua quy trình: có lịch sử trạng thái, có đối soát và hoàn tiền phát sinh tự nhiên.
        Order::query()->each(fn (Order $o) => $this->assertGreaterThanOrEqual(1, $o->histories()->count(), $o->order_code));
        $this->assertGreaterThan(0, Reconciliation::query()->count());
        $this->assertGreaterThan(0, Refund::query()->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::PendingPayment->value)->where('payment_method', 'momo')->count());
        $this->assertTrue(Order::query()->where('status', OrderStatus::PendingPayment->value)->get()->every(fn (Order $o) => ! $o->paymentExpired()));
    }

    public function test_seeder_is_rerunnable_without_duplicates(): void
    {
        $orders = Order::query()->count();
        $moves = StockMovement::query()->count();
        $this->seed(OrderSeeder::class);
        $this->assertSame($orders, Order::query()->count());
        $this->assertSame($moves, StockMovement::query()->count());
    }

    public function test_seeded_stock_ledger_balances(): void
    {
        foreach (StockLevel::all() as $s) {
            $m = StockMovement::query()->where('variant_id', $s->variant_id);
            $onHand = (int) (clone $m)->whereIn('type', ['receive', 'issue', 'adjust', 'commit', 'return'])->sum('quantity');
            $this->assertSame($s->on_hand, $onHand, "on_hand biến thể {$s->variant_id}");
            $reserved = (int) (clone $m)->where('type', 'reserve')->sum('quantity')
                - (int) (clone $m)->where('type', 'release')->sum('quantity')
                + (int) (clone $m)->where('type', 'commit')->sum('quantity'); // commit ghi số âm
            $this->assertSame($s->reserved, $reserved, "reserved biến thể {$s->variant_id}");
            $this->assertGreaterThanOrEqual(0, $s->on_hand - $s->reserved);
        }
    }

    public function test_seed_operator_cannot_log_in_with_a_known_password(): void
    {
        $op = User::query()->where('email', OrderSeeder::OPERATOR_EMAIL)->sole();
        $this->assertTrue($op->isAdmin());
        $this->postJson('/api/v1/auth/login', ['email' => $op->email, 'password' => 'password'])->assertStatus(422);
    }
}
