<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** OWASP A03 (XSS): API trả nội dung người dùng nhập dưới dạng chữ; giao diện không dùng v-html nên trình duyệt không chạy mã chèn vào. */
#[Group('security')]
class XssTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_text_is_stored_and_returned_as_text(): void
    {
        $script = '<script>alert(1)</script>';
        $u = User::factory()->create();
        $this->actingAs($u)->postJson('/api/v1/account/addresses', [
            'recipient_name' => $script, 'phone' => '0912345678', 'province_code' => '19', 'ward' => '<img src=x onerror=alert(1)>', 'street' => 'Xóm 1',
        ])->assertCreated()->assertJsonPath('data.recipient_name', $script);
        $this->actingAs($u)->getJson('/api/v1/account/addresses')->assertJsonPath('data.0.recipient_name', $script);
    }

    public function test_frontend_never_renders_raw_html(): void
    {
        $offenders = [];
        foreach (File::allFiles(resource_path('js')) as $f) {
            if (in_array($f->getExtension(), ['vue', 'ts'], true) && preg_match('/v-html|innerHTML\s*=/', $f->getContents())) {
                $offenders[] = $f->getRelativePathname();
            }
        }
        $this->assertSame([], $offenders);
    }
}
