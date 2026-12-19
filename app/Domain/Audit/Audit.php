<?php

namespace App\Domain\Audit;

use Illuminate\Database\Eloquent\Model;

/** Ghi nhật ký thao tác quản trị (NFR khả năng truy vết). */
class Audit
{
    public static function record(string $action, ?Model $subject = null, array $changes = []): AuditLog
    {
        return AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => $changes ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
