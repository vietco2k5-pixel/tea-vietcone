<?php

namespace Tests\Feature\Shipping;

use App\Domain\Shipping\ShippingCalculator;
use App\Domain\Shipping\ShippingZone;
use App\Domain\Shipping\UnsupportedShippingArea;
use App\Models\User;
use Database\Seeders\ShippingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-25, SHP-01..11 (BPM-20). */
#[Group('FR-06')]
#[Group('FR-25')]
class ShippingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ShippingSeeder::class);
    }

    private function calc(): ShippingCalculator
    {
        return app(ShippingCalculator::class);
    }

    public function test_shp06_order_reaching_threshold_ships_free(): void
    {
        $q = $this->calc()->quote('19', 500000);
        $this->assertSame(0, $q->fee);
        $this->assertSame(15000, $q->baseFee);
        $this->assertTrue($q->freeShipping);
        $this->assertTrue($q->codEnabled);
    }

    public function test_below_threshold_reports_remaining(): void
    {
        $q = $this->calc()->quote('19', 450000);
        $this->assertSame(15000, $q->fee);
        $this->assertSame(50000, $q->freeShippingRemaining);
        $this->assertSame(40000, $this->calc()->quote('79', 100000)->fee);
    }

    public function test_shp07_unsupported_province_rejected(): void
    {
        ShippingZone::where('name', 'Toàn quốc')->first()->provinces()->where('province_code', '79')->delete();
        $this->expectException(UnsupportedShippingArea::class);
        $this->calc()->quote('79', 100000);
    }

    public function test_quote_endpoint_returns_422_for_unsupported_area(): void
    {
        ShippingZone::query()->update(['is_active' => false]);
        $this->getJson('/api/v1/shipping/quote?province_code=19&subtotal=100000')
            ->assertUnprocessable()->assertJsonPath('code', 'unsupported_area');
    }

    public function test_shp03_province_cannot_belong_to_two_zones(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/v1/admin/shipping-zones', ['name' => 'Thử', 'shipping_fee' => 10000, 'cod_enabled' => true, 'province_codes' => ['19']])
            ->assertUnprocessable()->assertJsonValidationErrors('province_codes.0');
    }

    public function test_shp04_fee_cannot_be_negative(): void
    {
        $zone = ShippingZone::first();
        $this->actingAs(User::factory()->admin()->create())
            ->patchJson("/api/v1/admin/shipping-zones/{$zone->id}", ['shipping_fee' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors('shipping_fee');
    }

    public function test_admin_updates_zone_provinces_and_settings(): void
    {
        $admin = User::factory()->admin()->create();
        $zone = ShippingZone::where('name', 'Thái Nguyên')->first();
        $this->actingAs($admin)->patchJson("/api/v1/admin/shipping-zones/{$zone->id}", ['shipping_fee' => 20000, 'cod_enabled' => false])
            ->assertOk()->assertJsonPath('data.province_codes', ['19']);
        $this->actingAs($admin)->putJson('/api/v1/admin/shipping-settings', ['free_shipping_enabled' => true, 'free_shipping_threshold' => 300000])->assertOk();

        $q = $this->calc()->quote('19', 350000);
        $this->assertSame(0, $q->fee);
        $this->assertFalse($q->codEnabled);
    }

    public function test_disabled_free_shipping_always_charges(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson('/api/v1/admin/shipping-settings', ['free_shipping_enabled' => false, 'free_shipping_threshold' => 500000])->assertOk();
        $q = $this->calc()->quote('19', 2000000);
        $this->assertSame(15000, $q->fee);
        $this->assertNull($q->freeShippingRemaining);
    }

    public function test_customer_cannot_manage_zones(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/admin/shipping-zones')->assertForbidden();
    }
}
