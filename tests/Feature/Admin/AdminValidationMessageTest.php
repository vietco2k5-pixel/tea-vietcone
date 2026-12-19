<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Thông báo lỗi tiếng Việt đúng ngữ cảnh ở form quản trị (Global Constraints). */
class AdminValidationMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_product_and_category_names_use_specific_labels(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/api/v1/admin/products', [])
            ->assertUnprocessable()->assertJsonPath('errors.name.0', 'Vui lòng nhập tên sản phẩm.');
        $this->actingAs($admin)->postJson('/api/v1/admin/categories', [])
            ->assertUnprocessable()->assertJsonPath('errors.name.0', 'Vui lòng nhập tên danh mục.');
    }
}
