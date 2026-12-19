<?php

namespace Database\Seeders;

use App\Domain\Settings\Setting;
use App\Domain\Shipping\ShippingZone;
use App\Domain\Shipping\ShippingZoneProvince;
use App\Support\Provinces;
use Illuminate\Database\Seeder;

/** Cấu hình vận chuyển mẫu; quản trị viên sửa được trên trang quản trị. Chạy lại không tạo trùng. */
class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        if (ShippingZone::exists()) {
            return;
        }
        $north = ['01', '04', '08', '11', '12', '14', '15', '20', '22', '24', '25', '31', '33', '37'];
        $zones = [
            ['Thái Nguyên', 15000, ['19']],
            ['Miền Bắc', 30000, $north],
            ['Toàn quốc', 40000, array_values(array_diff(Provinces::codes(), ['19'], $north))],
        ];
        foreach ($zones as [$name, $fee, $codes]) {
            $zone = ShippingZone::create(['name' => $name, 'shipping_fee' => $fee, 'cod_enabled' => true, 'is_active' => true]);
            foreach ($codes as $code) {
                ShippingZoneProvince::create(['shipping_zone_id' => $zone->id, 'province_code' => $code]);
            }
        }
        Setting::put('free_shipping_enabled', true);
        Setting::put('free_shipping_threshold', 500000);
    }
}
