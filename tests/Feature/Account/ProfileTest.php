<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-01; UC-03 */
#[Group('FR-01')]
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_updates_name_and_phone(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patchJson('/api/v1/account/profile', ['name' => 'Trần Thị Bình', 'phone' => '+84987654321'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Trần Thị Bình')
            ->assertJsonPath('data.phone', '0987654321');
    }

    public function test_change_password_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'matkhau123']);

        $this->actingAs($user)->putJson('/api/v1/account/password', [
            'current_password' => 'sai12345', 'password' => 'matkhaumoi9', 'password_confirmation' => 'matkhaumoi9',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    }

    public function test_change_password_succeeds_with_current_password(): void
    {
        $user = User::factory()->create(['password' => 'matkhau123']);

        $this->actingAs($user)->putJson('/api/v1/account/password', [
            'current_password' => 'matkhau123', 'password' => 'matkhaumoi9', 'password_confirmation' => 'matkhaumoi9',
        ])->assertNoContent();
        $this->assertTrue(Hash::check('matkhaumoi9', $user->fresh()->password));
    }

    public function test_provinces_list_has_34_units(): void
    {
        $this->getJson('/api/v1/provinces')->assertOk()->assertJsonCount(34, 'data')
            ->assertJsonFragment(['code' => '19', 'name' => 'Tỉnh Thái Nguyên']);
    }
}
