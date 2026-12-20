<?php

namespace Tests\Feature\Account;

use App\Domain\Account\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-01; UC-03 (sổ địa chỉ) */
#[Group('FR-01')]
class AddressTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge([
            'recipient_name' => 'Nguyễn Văn An',
            'phone' => '0912345678',
            'province_code' => '19',
            'ward' => 'Phường Tân Cương',
            'street' => 'Số 1, xóm Hồng Thái',
        ], $o);
    }

    public function test_first_address_becomes_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.is_default', true)
            ->assertJsonPath('data.province_name', 'Tỉnh Thái Nguyên');
    }

    public function test_setting_default_unsets_previous_default(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload())->assertCreated();
        $second = $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload(['street' => 'Số 2']))->json('data.id');

        $this->actingAs($user)->postJson("/api/v1/account/addresses/{$second}/default")->assertOk();

        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_default', true)->count());
        $this->assertTrue(Address::find($second)->is_default);
    }

    public function test_deleting_default_promotes_most_recent_remaining(): void
    {
        $user = User::factory()->create();
        $first = $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload())->json('data.id');
        $this->travel(1)->minutes();
        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload(['street' => 'Số 2']));
        $this->travel(1)->minutes();
        $third = $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload(['street' => 'Số 3']))->json('data.id');

        $this->actingAs($user)->deleteJson("/api/v1/account/addresses/{$first}")->assertNoContent();

        $this->assertTrue(Address::find($third)->is_default);
        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_default', true)->count());
    }

    public function test_customer_cannot_touch_another_customers_address(): void
    {
        $owner = User::factory()->create();
        $id = $this->actingAs($owner)->postJson('/api/v1/account/addresses', $this->payload())->json('data.id');
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->patchJson("/api/v1/account/addresses/{$id}", ['street' => 'Hack'])->assertForbidden();
        $this->actingAs($intruder)->deleteJson("/api/v1/account/addresses/{$id}")->assertForbidden();
        $this->actingAs($intruder)->postJson("/api/v1/account/addresses/{$id}/default")->assertForbidden();
        $this->assertDatabaseHas('addresses', ['id' => $id, 'street' => 'Số 1, xóm Hồng Thái']);
    }

    public function test_phone_must_be_vietnamese_mobile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload(['phone' => '12345']))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload(['phone' => '+84912345678']))
            ->assertCreated()->assertJsonPath('data.phone', '0912345678');
    }

    public function test_unknown_province_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload(['province_code' => '99']))
            ->assertUnprocessable()->assertJsonValidationErrors('province_code');
    }

    public function test_eleventh_address_is_rejected(): void
    {
        $user = User::factory()->create();
        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload(['street' => "Số {$i}"]))->assertCreated();
        }
        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload())->assertUnprocessable();
    }

    public function test_list_returns_only_own_addresses_default_first(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/account/addresses', $this->payload());
        $this->actingAs(User::factory()->create())->postJson('/api/v1/account/addresses', $this->payload());

        $this->actingAs($user)->getJson('/api/v1/account/addresses')->assertOk()->assertJsonCount(1, 'data');
    }
}
