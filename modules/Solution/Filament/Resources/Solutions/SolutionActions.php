<?php

namespace Modules\Solution\Filament\Resources\Solutions;

use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Shared\Rules\RupeeAmount;
use Modules\Shared\Support\Money;
use Modules\Solution\Actions\ChooseMinimumPrice;
use Modules\Solution\Actions\OverridePrice;
use Modules\Solution\Actions\RequestSolution;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Exceptions\WrongPricingSettings;
use Modules\Solution\Filament\FieldMessages;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\CatalogueRepository;
use Modules\Solution\Services\PriceRights;

/** What a person can do on the page of a solution. */
final class SolutionActions
{
    /** @return list<Action> */
    public static function make(int $solutionId): array
    {
        $solution = fn (): Solution => Solution::query()->with(['currentPrice', 'modules'])->findOrFail($solutionId);

        return [self::changePrice($solution), self::chooseMinimumPrice($solution), self::designAgain($solution)];
    }

    /** @param  Closure(): Solution  $solution */
    private static function changePrice(Closure $solution): Action
    {
        return self::priceAction('change_price', 'Change price')
            ->visible(fn (): bool => $solution()->currentPrice !== null)
            ->modalDescription(fn (): string => 'The price now is '.Money::format($solution()->currentPrice->price_paise)
                .'. The new one cannot be below the minimum price. The old one stays in the history.')
            ->schema([
                TextInput::make('price')
                    ->label('New price')
                    ->prefix('₹')
                    ->inputMode('decimal')
                    ->required()
                    ->rule(new RupeeAmount),
                Textarea::make('reason')->label('Reason')->required()->maxLength(500),
            ])
            ->action(fn (array $data, Schema $schema) => self::run($schema, function () use ($solution, $data): void {
                app(OverridePrice::class)->handle(
                    Filament::auth()->user(),
                    $solution()->id,
                    Money::toPaise((string) $data['price']),
                    $data['reason'],
                );
                self::notify('The price was changed.');
            }));
    }

    /** @param  Closure(): Solution  $solution */
    private static function chooseMinimumPrice(Closure $solution): Action
    {
        return self::priceAction('choose_minimum_price', 'Choose minimum price')
            // Without a main module there is nothing to price, whatever a person chooses.
            ->visible(fn (): bool => $solution()->status === SolutionStatus::NeedsPerson
                && $solution()->modules->contains('is_optional', false))
            ->modalDescription('The solution then gets its price, and its demo is made with the paid Claude API, so it costs money.')
            ->schema([
                Select::make('minimum_price_id')
                    ->label('Minimum price')
                    ->required()
                    ->searchable()
                    ->options(fn (CatalogueRepository $catalogue): array => $catalogue->active()->minimumPrices
                        ->map(fn (MinimumPrice $price): string => "{$price->solution}, ".Money::format($price->minimum_price_paise))
                        ->all()),
            ])
            ->action(fn (array $data, Schema $schema) => self::run($schema, function () use ($solution, $data): void {
                app(ChooseMinimumPrice::class)->handle(
                    Filament::auth()->user(),
                    $solution()->id,
                    MinimumPrice::query()->findOrFail($data['minimum_price_id']),
                );
                self::notify('The solution has its price.');
            }));
    }

    /** @param  Closure(): Solution  $solution */
    private static function designAgain(Closure $solution): Action
    {
        return Action::make('design_again')
            ->label('Design again')
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize(fn (): bool => Gate::allows('create', Solution::class))
            ->visible(fn (): bool => $solution()->status === SolutionStatus::Failed)
            ->requiresConfirmation()
            ->modalDescription('This uses the paid Claude API, so it costs money. A design that is already finished is not paid for again.')
            ->action(fn (?Schema $schema) => self::run($schema, function () use ($solution): void {
                app(RequestSolution::class)->handle(Filament::auth()->user(), $solution()->id);
                self::notify('The solution is in the queue.');
            }));
    }

    private static function priceAction(string $name, string $label): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedCurrencyRupee)
            ->authorize(fn (PriceRights $rights): bool => $rights->allows(Filament::auth()->user()));
    }

    /** @param  Closure(): void  $change */
    private static function run(?Schema $form, Closure $change): void
    {
        try {
            $change();
        } catch (ActionRefused|WrongPricingSettings $refused) {
            Notification::make()->title($refused->getMessage())->danger()->persistent()->send();
        } catch (ValidationException $wrong) {
            throw $form === null ? $wrong : FieldMessages::under($form, $wrong);
        }
    }

    private static function notify(string $title): void
    {
        Notification::make()->title($title)->success()->send();
    }
}
