<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Giới hạn tần suất tính riêng theo từng route: dùng hết lượt ở giỏ hàng không khóa đăng ký. */
#[Group('security')]
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_limits_are_per_route(): void
    {
        Notification::fake();
        for ($i = 0; $i < 60; $i++) {
            $this->postJson('/api/v1/cart/preview', ['items' => []]);
        }
        $this->postJson('/api/v1/cart/preview', ['items' => []])->assertStatus(429);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Nguyễn Văn An', 'email' => 'an@example.test', 'phone' => '0912345678',
            'password' => 'matkhau123', 'password_confirmation' => 'matkhau123',
        ])->assertCreated();
    }
}
