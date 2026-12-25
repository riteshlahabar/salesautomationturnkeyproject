<?php

namespace Modules\Leads\Filament\Resources\Uploads;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Leads\Actions\AcceptReviewRow;
use Modules\Leads\Actions\MarkRowAsDuplicate;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Models\LeadImportRow;
use Modules\Shared\Exceptions\ActionRefused;

/**
 * What a person can decide about a row that could be a business we already have.
 */
final class ReviewActions
{
    /**
     * @return list<Action>
     */
    public static function make(): array
    {
        return [
            self::action('add_as_new', 'Add as new')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('success')
                ->modalDescription('It is a different business. It is added, and AI research starts for it.')
                ->action(self::decide(fn (LeadImportRow $row) => app(AcceptReviewRow::class)->handle($row), 'The business was added.')),
            self::action('mark_duplicate', 'Mark as duplicate')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->modalDescription('It is a business we already have. Nothing is added.')
                ->action(self::decide(fn (LeadImportRow $row) => app(MarkRowAsDuplicate::class)->handle($row), 'The row was marked as duplicate.')),
        ];
    }

    private static function action(string $name, string $label): Action
    {
        return Action::make($name)
            ->label($label)
            ->authorize('update')
            ->visible(fn (LeadImportRow $record): bool => $record->status === ImportRowStatus::Review)
            ->requiresConfirmation();
    }

    /**
     * @param  Closure(LeadImportRow): mixed  $decision
     */
    private static function decide(Closure $decision, string $done): Closure
    {
        return function (LeadImportRow $record) use ($decision, $done): void {
            try {
                $decision($record);
                Notification::make()->title($done)->success()->send();
            } catch (ActionRefused $refused) {
                self::refuse([$refused->getMessage()]);
            } catch (ValidationException $wrong) {
                self::refuse(Arr::flatten($wrong->errors()));
            }
        };
    }

    /**
     * Messages can hold names from the file, and a notification shows HTML, so they are escaped.
     *
     * @param  list<string>  $messages
     */
    private static function refuse(array $messages): void
    {
        Notification::make()->title('Nothing was changed.')->body(e(implode(' ', $messages)))->danger()->persistent()->send();
    }
}
