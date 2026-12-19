<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController
{
    public function __invoke(Request $request): JsonResponse
    {
        $f = $request->validate(['action' => ['nullable', 'string', 'max:100'], 'actor' => ['nullable', 'integer']]);
        $q = AuditLog::query()->with('actor:id,name,email');
        if (! empty($f['action'])) {
            $q->where('action', 'like', addcslashes($f['action'], '%_\\').'%');
        }
        if (! empty($f['actor'])) {
            $q->where('actor_id', $f['actor']);
        }
        $page = $q->orderByDesc('id')->paginate(30)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (AuditLog $l) => [
                'id' => $l->id,
                'action' => $l->action,
                'subject_type' => $l->subject_type,
                'subject_id' => $l->subject_id,
                'changes' => $l->changes,
                'ip' => $l->ip,
                'actor' => $l->actor ? ['id' => $l->actor->id, 'name' => $l->actor->name, 'email' => $l->actor->email] : null,
                'created_at' => $l->created_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }
}
