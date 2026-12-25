<?php

namespace Modules\Proposal\Filament\Resources\Proposals;

use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Modules\Proposal\Actions\ApproveProposal;
use Modules\Proposal\Actions\RequestVersion;
use Modules\Proposal\Actions\SendAgain;
use Modules\Proposal\Actions\SendBackProposal;
use Modules\Proposal\Enums\ProposalState;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Services\BlockedDemo;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Shared\Support\Money;

/** The buttons above a proposal. The actions check again whether a step is possible, and say why when it is not. */
class ProposalActions
{
    /**
     * @param  Closure(): ProposalVersion  $version  The one on the screen
     * @param  Closure(): ProposalState  $state
     * @param  Closure(): mixed  $forget  Makes both be read again
     * @return list<Action>
     */
    public static function make(Closure $version, Closure $state, Closure $forget): array
    {
        return [
            Action::make('approve')
                ->label('Approve and send')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->authorize(fn (): bool => Gate::allows('approve', $version()))
                ->visible(fn (): bool => $version()->status === VersionStatus::Waiting && $state() !== ProposalState::Replaced)
                ->requiresConfirmation()
                ->modalDescription(fn (): string => trim("Version {$version()->version} with the price ".Money::format($version()->essentials_price_paise)
                    ." and demo version {$version()->demoVersion->version} goes to the IntentScore portal, exactly as shown on this page. "
                    .app(BlockedDemo::class)->warning($version())))
                ->action(self::orRefuse(function () use ($version): void {
                    app(ApproveProposal::class)->handle(Filament::auth()->user(), $version()->id);
                    self::say('Approved. The proposal is being sent to the portal.');
                }, $forget)),
            Action::make('send_back')
                ->label('Send back')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('danger')
                ->authorize(fn (): bool => Gate::allows('approve', $version()))
                ->visible(fn (): bool => $version()->status === VersionStatus::Waiting && $state() !== ProposalState::Replaced)
                ->modalDescription('This version will not be sent. Change the texts to make a new version.')
                ->schema([
                    Textarea::make('reason')->label('Reason')->required()->maxLength(SendBackProposal::LONGEST_REASON)->rows(3)
                        ->validationMessages(['required' => 'Write what has to change.']),
                ])
                ->action(self::orRefuse(function (array $data) use ($version): void {
                    app(SendBackProposal::class)->handle(Filament::auth()->user(), $version()->id, $data['reason']);
                    self::say('The version was sent back.');
                }, $forget)),
            Action::make('edit_texts')
                ->label('Edit the texts')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->authorize(fn (): bool => Gate::allows('update', $version()))
                ->visible(fn (): bool => $version()->content !== null
                    && $version()->proposal->latestVersion->is($version())
                    && $state() !== ProposalState::OutOfDate)
                ->url(fn (): string => ProposalResource::getUrl('edit', ['record' => $version()->proposal_id])),
            Action::make('send_again')
                ->label('Send again')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->authorize(fn (): bool => Gate::allows('approve', $version()))
                ->visible(fn (): bool => $state() === ProposalState::SendingFailed)
                ->requiresConfirmation()
                ->action(self::orRefuse(function () use ($version): void {
                    app(SendAgain::class)->handle($version()->id);
                    self::say('The proposal is being sent to the portal again.');
                }, $forget)),
            Action::make('new_version')
                ->label(fn (): string => $state() === ProposalState::WritingFailed ? 'Try again' : 'Make a new version')
                ->icon(Heroicon::OutlinedArrowPath)
                ->authorize(fn (): bool => Gate::allows('update', $version()))
                ->visible(fn (): bool => in_array($state(), [ProposalState::WritingFailed, ProposalState::OutOfDate], true))
                ->requiresConfirmation()
                ->modalDescription('The texts are used again when the solution is the same. When it is not, this uses the paid Claude API, so it costs money.')
                ->action(self::orRefuse(function (Page $livewire) use ($version): void {
                    $new = app(RequestVersion::class)->handle($version());
                    $livewire->redirect(ProposalResource::getUrl('view', ['record' => $new->proposal_id]));
                }, $forget)),
        ];
    }

    /** Shows a refused step as a message. */
    private static function orRefuse(Closure $step, Closure $forget): Closure
    {
        return function (Page $livewire, array $data) use ($step, $forget): void {
            try {
                app()->call($step, ['livewire' => $livewire, 'data' => $data]);
            } catch (ActionRefused $refused) {
                Notification::make()->title($refused->getMessage())->danger()->persistent()->send();
            } finally {
                $forget();
            }
        };
    }

    private static function say(string $message): void
    {
        Notification::make()->title($message)->success()->send();
    }
}
