<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Account\CustomerAdminService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerAdminController
{
    public function __construct(private CustomerAdminService $service) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,locked'],
        ]);

        $q = User::query()->where('role', 'customer')->withCount('addresses');
        if (! empty($f['q'])) {
            $term = '%'.addcslashes(mb_strtolower($f['q']), '%_\\').'%';
            $q->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', [$term])->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
        }
        if (! empty($f['status'])) {
            $q->where('status', $f['status']);
        }

        $page = $q->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (User $u) => $this->present($u)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function lock(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return response()->json(['data' => $this->present($this->service->lock($user, $data['reason'], $request->user()))]);
    }

    public function unlock(User $user): JsonResponse
    {
        return response()->json(['data' => $this->present($this->service->unlock($user))]);
    }

    /** @return array<string, mixed> */
    private function present(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'status' => $u->status->value,
            'email_verified' => $u->hasVerifiedEmail(),
            'locked_at' => $u->locked_at?->toIso8601String(),
            'locked_reason' => $u->locked_reason,
            'addresses_count' => $u->addresses_count ?? null,
            'created_at' => $u->created_at?->toIso8601String(),
        ];
    }
}
