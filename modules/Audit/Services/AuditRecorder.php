<?php

namespace Modules\Audit\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\Audit\Contracts\Auditable;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Support\AuditValues;

/**
 * The only place that writes to the audit log.
 */
class AuditRecorder
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function change(AuditAction $action, Model&Auditable $record, array $old = [], array $new = []): void
    {
        $this->write($action, Auth::user(), [
            'record_type' => $record->auditType(),
            'record_id' => $record->getKey(),
            'record_name' => $record->auditName(),
            'old_values' => $record->auditValues($old),
            'new_values' => $record->auditValues($new),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  Authenticatable|null  $user  who uploaded the file, when a queued job reads it
     */
    public function import(string $list, array $values, ?Authenticatable $user = null): void
    {
        $this->write(AuditAction::Imported, $user ?? Auth::user(), ['record_name' => $list, 'new_values' => $values]);
    }

    public function signIn(AuditAction $action, ?Authenticatable $user, ?string $email = null): void
    {
        $this->write($action, $user, ['record_name' => $email]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function write(AuditAction $action, ?Authenticatable $user, array $details): void
    {
        foreach (['old_values', 'new_values'] as $key) {
            $details[$key] = AuditValues::clean($details[$key] ?? []) ?: null;
        }

        AuditLog::query()->create([
            ...$details,
            'record_name' => isset($details['record_name']) ? Str::limit($details['record_name'], 250) : null,
            'action' => $action,
            'user_id' => $user?->getAuthIdentifier(),
            'user_name' => $user instanceof Auditable ? Str::limit($user->auditName(), 250) : null,
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
    }
}
