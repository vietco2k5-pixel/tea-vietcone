<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Tạo tài khoản quản trị khi có SEED_ADMIN_EMAIL và SEED_ADMIN_PASSWORD trong môi trường. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SEED_ADMIN_EMAIL');
        $password = env('SEED_ADMIN_PASSWORD');
        if (! $email || ! $password) {
            $this->command?->warn('Bỏ qua AdminSeeder: chưa đặt SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD.');

            return;
        }

        $user = User::firstOrNew(['email' => mb_strtolower($email)]);
        $user->fill(['name' => $user->name ?: 'Quản trị viên', 'password' => $password]);
        $user->forceFill(['role' => 'admin', 'email_verified_at' => $user->email_verified_at ?? now()])->save();
    }
}
