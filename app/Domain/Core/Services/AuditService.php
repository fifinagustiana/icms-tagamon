<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    public function log(
        string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $proyekId = null,
        ?User $actor = null
    ): AuditLog {
        $resolvedActor = $actor ?? auth()->user();
        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'user_id'        => $resolvedActor?->id,
            'action'         => $action,
            'auditable_type' => $auditable ? $auditable->getMorphClass() : null,
            'auditable_id'   => $auditable?->getKey(),
            'proyek_id'      => $proyekId,
            'old_values'     => $oldValues,
            'new_values'     => $newValues,
            'ip_address'     => $request?->ip(),
            'user_agent'     => $request?->userAgent(),
            'created_at'     => now(),
        ]);
    }
}
