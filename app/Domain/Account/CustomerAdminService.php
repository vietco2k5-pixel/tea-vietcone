<?php

namespace App\Domain\Account;

use App\Domain\Account\Enums\UserStatus;
use App\Domain\Audit\Audit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Khóa / mở tài khoản khách hàng (FR-15): khóa thì thu hồi mọi phiên và token, ghi nhật ký. */
class CustomerAdminService
{
    public function lock(User $customer, string $reason, User $actor): User
    {
        if ($customer->isAdmin() || $customer->is($actor)) {
            throw ValidationException::withMessages(['customer' => 'Chỉ có thể khóa tài khoản khách hàng, không khóa quản trị viên.']);
        }

        return DB::transaction(function () use ($customer, $reason) {
            $customer->forceFill(['status' => UserStatus::Locked, 'locked_at' => now(), 'locked_reason' => $reason])
                ->setRememberToken(Str::random(60));
            $customer->save();
            DB::table('sessions')->where('user_id', $customer->id)->delete();
            $customer->tokens()->delete();
            Audit::record('customer.lock', $customer, ['reason' => $reason]);

            return $customer;
        });
    }

    public function unlock(User $customer): User
    {
        $customer->forceFill(['status' => UserStatus::Active, 'locked_at' => null, 'locked_reason' => null])->save();
        Audit::record('customer.unlock', $customer);

        return $customer;
    }
}
