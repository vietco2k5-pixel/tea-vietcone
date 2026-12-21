<?php

namespace App\Http\Api\V1\Auth;

use App\Models\User;
use App\Support\Rules\VietnamesePhone;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;

class RegisterController
{
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => VietnamesePhone::normalize($data['phone']),
            'password' => $data['password'],
        ]);

        // Không tự đăng nhập: khách mở email bấm liên kết kích hoạt rồi đăng nhập.
        event(new Registered($user));

        return (new UserResource($user))->additional([
            'message' => 'Đăng ký thành công. Vui lòng mở email để kích hoạt tài khoản, sau đó đăng nhập.',
        ])->response()->setStatusCode(201);
    }
}
