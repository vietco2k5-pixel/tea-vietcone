<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Contact\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactMessageAdminController
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', 'in:new,handled']])['status'] ?? null;
        $page = ContactMessage::query()->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'new' THEN 0 ELSE 1 END")->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->json([
            'data' => $page->items(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function handled(ContactMessage $message): JsonResponse
    {
        $message->update(['status' => 'handled']);
        Audit::record('contact.handled', $message);

        return response()->json(['data' => $message]);
    }
}
