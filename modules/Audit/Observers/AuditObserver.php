<?php

namespace Modules\Audit\Observers;

use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Contracts\Auditable;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;

/**
 * Writes every create, update and delete, in the same database transaction as the change.
 */
class AuditObserver
{
    private const array IGNORED = ['id', 'created_at', 'updated_at', 'remember_token', 'email_verified_at'];

    public function __construct(private readonly AuditRecorder $recorder) {}

    public function created(Model&Auditable $record): void
    {
        $this->recorder->change(AuditAction::Created, $record, new: $this->current($record, array_keys($record->getAttributes())));
    }

    public function updated(Model&Auditable $record): void
    {
        $changed = array_diff(array_keys($record->getChanges()), self::IGNORED);
        $prices = array_filter($changed, fn (string $key): bool => str_ends_with($key, 'price_paise'));

        if (in_array('is_active', $changed, true)) {
            $this->change($record->getAttribute('is_active') ? AuditAction::SwitchedOn : AuditAction::SwitchedOff, $record, ['is_active']);
        }

        $this->change(AuditAction::PriceChanged, $record, $prices);
        $this->change(AuditAction::Updated, $record, array_diff($changed, $prices, ['is_active']));
    }

    public function deleted(Model&Auditable $record): void
    {
        $this->recorder->change(AuditAction::Deleted, $record, old: $this->previous($record, array_keys($record->getAttributes())));
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function change(AuditAction $action, Model&Auditable $record, array $keys): void
    {
        if ($keys !== []) {
            $this->recorder->change($action, $record, $this->previous($record, $keys), $this->current($record, $keys));
        }
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    private function current(Model $record, array $keys): array
    {
        return $this->values($keys, fn (string $key): mixed => $record->getAttribute($key));
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    private function previous(Model $record, array $keys): array
    {
        return $this->values($keys, fn (string $key): mixed => $record->getOriginal($key));
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    private function values(array $keys, callable $read): array
    {
        $values = [];

        foreach (array_diff($keys, self::IGNORED) as $key) {
            $values[$key] = $read($key);
        }

        return $values;
    }
}
