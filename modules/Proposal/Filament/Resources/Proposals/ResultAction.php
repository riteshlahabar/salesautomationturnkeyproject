<?php

namespace Modules\Proposal\Filament\Resources\Proposals;

use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Proposal\Actions\RecordResult;
use Modules\Proposal\Data\ResultInput;
use Modules\Proposal\Enums\LostReason;
use Modules\Proposal\Enums\ProposalOutcome;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalResult;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Shared\Rules\RupeeAmount;
use Modules\Shared\Support\Money;
use Modules\Solution\Filament\FieldMessages;

/** The button above a sent proposal that records won or lost, and corrects it later. */
class ResultAction
{
    /**
     * @param  Closure(): Proposal  $proposal
     * @param  Closure(): mixed  $forget  Makes the page read the proposal again
     */
    public static function make(Closure $proposal, Closure $forget): Action
    {
        return Action::make('record_result')
            ->label(fn (): string => $proposal()->result === null ? 'Record won or lost' : 'Correct the result')
            ->icon(Heroicon::OutlinedTrophy)
            ->color('gray')
            ->authorize(fn (): bool => Gate::allows('recordResult', Proposal::class))
            ->visible(fn (): bool => $proposal()->isSent())
            ->modalDescription('Every change is kept in the audit log. What was sent to the client does not change.')
            ->modalSubmitActionLabel('Save the result')
            ->fillForm(fn (): array => self::values($proposal()->result))
            ->schema(self::fields())
            ->action(function (array $data, Schema $schema) use ($proposal, $forget): void {
                try {
                    app(RecordResult::class)->handle(Filament::auth()->user(), $proposal()->id, self::input($data));
                    Notification::make()->title('The result was saved.')->success()->send();
                } catch (ActionRefused $refused) {
                    Notification::make()->title($refused->getMessage())->danger()->persistent()->send();
                } catch (ValidationException $wrong) {
                    throw FieldMessages::under($schema, $wrong);
                } finally {
                    $forget();
                }
            });
    }

    /** @return list<Radio|TextInput|Select|Textarea> */
    private static function fields(): array
    {
        $isWon = fn (Get $get): bool => $get('outcome') === ProposalOutcome::Won;
        $isLost = fn (Get $get): bool => $get('outcome') === ProposalOutcome::Lost;

        return [
            Radio::make('outcome')->label('Result')->options(ProposalOutcome::class)->inline()->required()->live()
                ->validationMessages(['required' => 'Choose won or lost.']),
            TextInput::make('deal_value')->label('Deal value')->prefix('₹')->inputMode('decimal')
                ->visible($isWon)->required()->rule(new RupeeAmount)
                ->validationMessages(['required' => 'Write the agreed amount in rupees.']),
            TextInput::make('advance')->label('Advance received')->prefix('₹')->inputMode('decimal')
                ->visible($isWon)->rule(new RupeeAmount(canBeZero: true))
                ->helperText('Leave it empty when nothing was paid yet.'),
            Select::make('lost_reason')->label('Reason')->options(LostReason::class)
                ->visible($isLost)->required()->live()
                ->validationMessages(['required' => 'Choose the reason.']),
            Textarea::make('note')->label('Note')->rows(3)->maxLength(ResultInput::LONGEST_NOTE)
                ->visible($isLost)
                ->required(fn (Get $get): bool => $get('lost_reason') === LostReason::Other)
                ->validationMessages(['required' => 'Write what the other reason is.']),
        ];
    }

    /** @return array<string, mixed> */
    private static function values(?ProposalResult $result): array
    {
        return $result === null ? [] : [
            'outcome' => $result->outcome,
            'deal_value' => $result->deal_value_paise === null ? null : Money::plain($result->deal_value_paise),
            'advance' => $result->advance_paise ? Money::plain($result->advance_paise) : null,
            'lost_reason' => $result->lost_reason,
            'note' => $result->note,
        ];
    }

    /** @param  array<string, mixed>  $data */
    private static function input(array $data): ResultInput
    {
        return $data['outcome'] === ProposalOutcome::Won
            ? ResultInput::won(Money::toPaise((string) $data['deal_value']), filled($data['advance']) ? Money::toPaise((string) $data['advance']) : 0)
            : ResultInput::lost($data['lost_reason'], $data['note'] ?? null);
    }
}
