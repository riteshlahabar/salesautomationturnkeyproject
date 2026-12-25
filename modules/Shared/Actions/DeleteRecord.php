<?php

namespace Modules\Shared\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Exceptions\ActionRefused;

class DeleteRecord
{
    public const string IN_USE = 'This record is in use, so it cannot be deleted. Switch it off instead.';

    /** PostgreSQL: foreign key violation, restrict violation. */
    private const array IN_USE_STATES = ['23503', '23001'];

    public function handle(Model $record, string $inUseMessage = self::IN_USE): void
    {
        try {
            DB::transaction(fn (): ?bool => $record->delete());
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), self::IN_USE_STATES, true)) {
                throw new ActionRefused($inUseMessage, previous: $exception);
            }

            throw $exception;
        }
    }
}
