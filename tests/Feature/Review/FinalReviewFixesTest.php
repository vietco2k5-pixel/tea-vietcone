<?php

namespace Tests\Feature\Review;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Các lỗi phát hiện ở lần rà soát cuối đợt 1. */
class FinalReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    /** Vercel kết thúc HTTPS ở biên: URL tài nguyên phải là https khi proxy báo X-Forwarded-Proto. */
    public function test_forwarded_https_generates_https_urls(): void
    {
        $this->get('/', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'che.example.com'])
            ->assertOk()
            ->assertSee('https://che.example.com/build/', false)
            ->assertDontSee('http://che.example.com/build/', false);
    }

    /** FR-14: hai quản trị viên điều chỉnh cùng lúc, người sau dựa trên số liệu cũ phải bị từ chối. */
    public function test_adjust_rejects_stale_expected_on_hand(): void
    {
        $admin = User::factory()->admin()->create();
        $v = ProductVariant::factory()->create();
        app(InventoryService::class)->receive($v, 10, null, null);

        $this->actingAs($admin)->postJson("/api/v1/admin/inventory/{$v->id}/adjust", ['on_hand' => 12, 'expected_on_hand' => 10, 'reason' => 'Kiểm kê A'])->assertOk();
        $this->actingAs($admin)->postJson("/api/v1/admin/inventory/{$v->id}/adjust", ['on_hand' => 15, 'expected_on_hand' => 10, 'reason' => 'Kiểm kê B'])
            ->assertUnprocessable()->assertJsonValidationErrors('on_hand');

        $this->assertSame(12, $v->fresh('stock')->stock->on_hand);
    }

    /** Ảnh tải lên không được ghi vào ổ đĩa tạm của container khi chạy production. */
    public function test_image_upload_on_local_disk_in_production_goes_to_database(): void
    {
        Storage::fake('public');
        config(['filesystems.product_images' => 'public', 'filesystems.allow_local_product_images' => false]);
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('a.jpg')])
            ->assertCreated();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame('database', $product->images()->sole()->disk);
    }

    /** Đổi mật khẩu thì thiết bị "ghi nhớ đăng nhập" cũ phải đăng nhập lại. */
    public function test_change_password_rotates_remember_token(): void
    {
        $user = User::factory()->create(['password' => 'matkhau123', 'remember_token' => 'old-token']);

        $this->actingAs($user)->putJson('/api/v1/account/password', [
            'current_password' => 'matkhau123', 'password' => 'matkhaumoi456', 'password_confirmation' => 'matkhaumoi456',
        ])->assertNoContent();

        $this->assertNotSame('old-token', $user->fresh()->remember_token);
    }

    public function test_locking_customer_rotates_remember_token(): void
    {
        $customer = User::factory()->create(['remember_token' => 'old-token']);
        $this->actingAs(User::factory()->admin()->create())
            ->postJson("/api/v1/admin/customers/{$customer->id}/lock", ['reason' => 'Gian lận'])->assertOk();

        $this->assertNotSame('old-token', $customer->fresh()->remember_token);
    }

    /** Một IP thử nhiều email khác nhau vẫn bị chặn. */
    public function test_login_is_throttled_per_ip_across_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => "khach{$i}@example.com", 'password' => 'sai-mat-khau1']);
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'khac@example.com', 'password' => 'sai-mat-khau1'])->assertStatus(429);
    }
}
