<?php

namespace Database\Seeders;

use App\Domain\Account\Address;
use App\Models\User;
use App\Support\Provinces;
use Illuminate\Database\Seeder;

/**
 * Tài khoản khách đã xác minh email để chạy kiểm thử đầu cuối, chỉ tạo khi đặt
 * SEED_E2E_CUSTOMER_EMAIL và SEED_E2E_CUSTOMER_PASSWORD (không có mật khẩu mặc định).
 */
class E2eCustomerSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SEED_E2E_CUSTOMER_EMAIL');
        $password = env('SEED_E2E_CUSTOMER_PASSWORD');
        if (! $email || ! $password) {
            return;
        }

        $user = User::firstOrNew(['email' => mb_strtolower($email)]);
        $user->fill(['name' => $user->name ?: 'Khách kiểm thử', 'phone' => $user->phone ?: '0987000111', 'password' => $password]);
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

        if (! $user->addresses()->exists()) {
            $a = new Address(['recipient_name' => 'Khách kiểm thử', 'phone' => '0987000111', 'province_code' => '19',
                'province_name' => Provinces::name('19'), 'ward' => 'Phường Tân Cương', 'street' => 'Xóm Nam Đồng', 'is_default' => true]);
            $a->user_id = $user->id;
            $a->save();
        }
    }
}
