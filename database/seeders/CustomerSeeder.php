<?php

namespace Database\Seeders;

use App\Domain\Account\Address;
use App\Models\User;
use App\Support\Provinces;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** 80 khách hàng thử nghiệm (email .invalid, không đăng nhập được bằng mật khẩu biết trước). */
class CustomerSeeder extends Seeder
{
    private const PROVINCES = ['19', '19', '19', '01', '01', '01', '79', '79', '31', '24', '25', '48', '22', '38', '40'];

    private const WARDS = ['Phường Tân Cương', 'Phường Phan Đình Phùng', 'Phường Gia Sàng', 'Phường Quyết Thắng', 'Xã Phúc Xuân'];

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/customers.json')), true);
        $hash = Hash::make(Str::random(40));

        foreach ($data as $i => $c) {
            $user = User::firstOrNew(['email' => $c['email']]);
            if (! $user->exists) {
                $user->fill(['name' => $c['name'], 'phone' => sprintf('09%08d', 10000000 + $i), 'password' => $hash]);
                $user->forceFill(['password' => $hash, 'email_verified_at' => now()->subDays(40)])->save();
            }

            if (! Address::where('user_id', $user->id)->exists()) {
                $code = self::PROVINCES[$i % count(self::PROVINCES)];
                $address = new Address([
                    'recipient_name' => $c['name'], 'phone' => $user->phone, 'province_code' => $code,
                    'province_name' => Provinces::name($code), 'ward' => self::WARDS[$i % count(self::WARDS)],
                    'street' => 'Số '.($i + 1).', địa chỉ mô phỏng', 'is_default' => true,
                ]);
                $address->user_id = $user->id;
                $address->save();
            }
        }
    }
}
