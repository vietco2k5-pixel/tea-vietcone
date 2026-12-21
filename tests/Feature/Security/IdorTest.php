<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Order\OrderTestHelpers;
use Tests\TestCase;

/** OWASP A01 (IDOR): khách không xem, sửa được tài nguyên của khách khác; khách thường không vào được API quản trị. */
#[Group('security')]
class IdorTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_other_customers_resources_are_404(): void
    {
        $this->seedShipping();
        $order = $this->placedOrder('cod');
        $owner = $order->user;
        $addressId = $owner->addresses()->value('id');
        $sessionId = DB::table('chat_sessions')->insertGetId(['user_id' => $owner->id, 'title' => 'riêng', 'criteria' => '{}', 'created_at' => now(), 'updated_at' => now()]);

        $b = $this->customerWithAddress();
        $deny = fn ($res) => $this->assertContains($res->status(), [403, 404], (string) $res->getContent());
        $deny($this->actingAs($b)->getJson("/api/v1/orders/{$order->order_code}"));
        $deny($this->actingAs($b)->get("/api/v1/orders/{$order->order_code}/invoice.pdf"));
        $deny($this->actingAs($b)->patchJson("/api/v1/account/addresses/{$addressId}", ['street' => 'Đổi trộm']));
        $deny($this->actingAs($b)->deleteJson("/api/v1/account/addresses/{$addressId}"));
        $deny($this->actingAs($b)->postJson("/api/v1/orders/{$order->order_code}/cancel-request", ['reason_code' => 'khong_con_nhu_cau']));
        $deny($this->actingAs($b)->postJson("/api/v1/orders/{$order->order_code}/return-request", ['reason' => 'khong_con_nhu_cau', 'items' => [['variant_id' => $order->items()->value('variant_id'), 'quantity' => 1]]]));
        $deny($this->actingAs($b)->getJson("/api/v1/advisor/sessions/{$sessionId}"));
        $deny($this->actingAs($b)->deleteJson("/api/v1/advisor/sessions/{$sessionId}"));
        $this->actingAs($b)->getJson('/api/v1/admin/orders')->assertForbidden();
        $this->actingAs($b)->getJson('/api/v1/admin/reports')->assertForbidden();

        $this->assertDatabaseHas('addresses', ['id' => $addressId, 'street' => 'Xóm 1']);
        $this->assertDatabaseHas('chat_sessions', ['id' => $sessionId]);
        $this->assertDatabaseCount('order_cancellation_requests', 0);
        $this->assertNotSame('Đổi trộm', User::find($owner->id)->addresses()->value('street'));
    }
}
