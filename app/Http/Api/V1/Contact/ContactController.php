<?php

namespace App\Http\Api\V1\Contact;

use App\Domain\Contact\ContactMessage;
use App\Support\Rules\VietnamesePhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', new VietnamesePhone],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        ContactMessage::create($data + ['user_id' => $request->user('sanctum')?->id, 'status' => 'new']);

        return response()->json(['message' => 'Đã nhận tin nhắn. Chúng tôi sẽ phản hồi trong giờ làm việc.'], 201);
    }
}
