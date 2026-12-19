<?php

namespace Tests\Feature\Contact;

use App\Domain\Contact\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang liên hệ: khách gửi câu hỏi qua form (spec mục 9, trang "Liên hệ"). */
class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_send_contact_message(): void
    {
        $this->postJson('/api/v1/contact', [
            'name' => 'Trần Thị Bình',
            'email' => 'Binh@Example.com',
            'phone' => '0912345678',
            'message' => 'Cửa hàng có giao hàng tới Đà Nẵng không?',
        ])->assertCreated()->assertJsonPath('message', 'Đã nhận tin nhắn. Chúng tôi sẽ phản hồi trong giờ làm việc.');

        $this->assertDatabaseHas('contact_messages', ['email' => 'binh@example.com', 'status' => 'new']);
    }

    public function test_contact_message_requires_name_contact_and_message(): void
    {
        $this->postJson('/api/v1/contact', ['name' => '', 'message' => 'ngắn'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'message']);
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_is_rate_limited(): void
    {
        $payload = ['name' => 'A', 'email' => 'a@example.com', 'message' => 'Xin tư vấn chè biếu Tết giúp mình.'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/contact', $payload)->assertCreated();
        }
        $this->postJson('/api/v1/contact', $payload)->assertStatus(429);
    }
}
