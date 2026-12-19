<?php

namespace App\Http\Api\V1\Account;

use App\Http\Api\V1\Auth\UserResource;
use App\Support\Rules\VietnamesePhone;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ProfileController
{
    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'phone' => ['sometimes', 'required', 'string', new VietnamesePhone],
        ]);
        if (isset($data['phone'])) {
            $data['phone'] = VietnamesePhone::normalize($data['phone']);
        }
        $request->user()->update($data);

        return new UserResource($request->user());
    }

    public function changePassword(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        // Đăng xuất các phiên khác của tài khoản, giữ phiên hiện tại.
        if ($request->hasSession()) {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        return response()->noContent();
    }
}
