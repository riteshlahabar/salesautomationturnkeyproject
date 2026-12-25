<?php

namespace Modules\Audit\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Modules\Audit\Contracts\TechnicalRecords;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Models\AuditLog;

class OldSignIns implements TechnicalRecords
{
    public function name(): string
    {
        return 'sign_ins';
    }

    public function countBefore(CarbonInterface $time): int
    {
        return $this->before($time)->count();
    }

    public function deleteBefore(CarbonInterface $time, int $limit): int
    {
        $ids = $this->before($time)->orderBy('id')->limit($limit)->pluck('id');

        return $this->before($time)->whereIn('id', $ids)->delete();
    }

    /** The plain query, because the model refuses every delete. */
    private function before(CarbonInterface $time): Builder
    {
        return AuditLog::query()->toBase()
            ->whereIn('action', [AuditAction::Login->value, AuditAction::Logout->value, AuditAction::FailedLogin->value])
            ->where('created_at', '<', $time);
    }
}
