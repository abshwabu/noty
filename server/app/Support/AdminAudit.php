<?php

namespace App\Support;

use App\Models\AdminAuditLog;
use Illuminate\Http\Request;

final class AdminAudit
{
    public static function record(Request $request, string $action, ?string $targetType = null, ?string $targetId = null, array $metadata = []): void
    {
        AdminAuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => $request->ip(),
            'metadata' => $metadata,
        ]);
    }
}
