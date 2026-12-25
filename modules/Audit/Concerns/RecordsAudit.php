<?php

namespace Modules\Audit\Concerns;

use Modules\Audit\Observers\AuditObserver;

/**
 * Add with the Auditable contract: every create, update, switch and delete is then recorded.
 */
trait RecordsAudit
{
    public static function bootRecordsAudit(): void
    {
        static::whenBooted(fn () => static::observe(AuditObserver::class));
    }

    public function auditType(): string
    {
        return ucfirst(mb_strtolower(preg_replace('/(?<!^)(?=[A-Z])/', ' ', class_basename($this))));
    }

    public function auditValues(array $values): array
    {
        return $values;
    }
}
