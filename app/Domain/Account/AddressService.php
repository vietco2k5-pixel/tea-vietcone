<?php

namespace App\Domain\Account;

use App\Models\User;
use App\Support\Provinces;
use App\Support\Rules\VietnamesePhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddressService
{
    public const MAX_ADDRESSES = 10;

    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $count = Address::where('user_id', $user->id)->count();
            if ($count >= self::MAX_ADDRESSES) {
                throw ValidationException::withMessages(['address' => 'Mỗi tài khoản lưu tối đa '.self::MAX_ADDRESSES.' địa chỉ.']);
            }

            $makeDefault = $count === 0 || ! empty($data['is_default']);
            if ($makeDefault) {
                Address::where('user_id', $user->id)->update(['is_default' => false]);
            }

            $address = new Address($this->normalize($data));
            $address->user_id = $user->id;
            $address->is_default = $makeDefault;
            $address->save();

            return $address;
        });
    }

    public function update(Address $address, array $data): Address
    {
        unset($data['is_default']);
        $address->fill($this->normalize($data))->save();

        return $address;
    }

    public function setDefault(Address $address): void
    {
        DB::transaction(function () use ($address) {
            User::whereKey($address->user_id)->lockForUpdate()->first();
            Address::where('user_id', $address->user_id)->update(['is_default' => false]);
            Address::whereKey($address->id)->update(['is_default' => true]);
        });
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address) {
            User::whereKey($address->user_id)->lockForUpdate()->first();
            $wasDefault = Address::whereKey($address->id)->value('is_default');
            $address->delete();

            if ($wasDefault) {
                $next = Address::where('user_id', $address->user_id)
                    ->orderByDesc('updated_at')->orderByDesc('id')->first();
                $next?->forceFill(['is_default' => true])->save();
            }
        });
    }

    private function normalize(array $data): array
    {
        if (isset($data['province_code'])) {
            $data['province_name'] = Provinces::name($data['province_code']);
        }
        if (isset($data['phone'])) {
            $data['phone'] = VietnamesePhone::normalize($data['phone']);
        }

        return $data;
    }
}
