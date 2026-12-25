<?php

namespace Modules\Research\Filament\Resources\Dossiers\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Modules\Leads\Models\Business;
use Modules\Research\Actions\RequestResearch;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Filament\Resources\Dossiers\DossierResource;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Repositories\DossierRepository;
use Modules\Shared\Exceptions\ActionRefused;

/** The newest research of one business. Read only, apart from starting research. */
class ViewResearch extends Page
{
    protected static string $resource = DossierResource::class;

    protected static ?string $breadcrumb = 'View';

    protected string $view = 'research::view-research';

    #[Locked]
    public int $businessId;

    public function mount(int|string $business): void
    {
        // Before the lookup, so nobody without the menu learns which businesses exist.
        static::authorizeResourceAccess();

        $id = filter_var($business, FILTER_VALIDATE_INT);
        abort_if($id === false || ! Business::query()->whereKey($id)->exists(), 404);

        $this->businessId = $id;
    }

    public function getTitle(): string
    {
        return $this->business()->business_name;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'business' => $this->business(),
            'dossier' => app(DossierRepository::class)->reportFor($this->businessId),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->startAction(
                'continue',
                fn (?ResearchDossier $latest): bool => $latest === null || $latest->status === DossierStatus::Failed,
                newVersion: false,
            )
                ->label(fn (): string => $this->latest() === null ? 'Start research' : 'Continue')
                ->modalDescription('This uses the paid Claude API, so it costs money. Steps that are already finished are not paid for again.'),
            $this->startAction(
                'research_again',
                fn (?ResearchDossier $latest): bool => $latest?->completed_at !== null,
                newVersion: true,
            )
                ->label('Research again')
                ->modalDescription('This makes a new version and uses the paid Claude API, so it costs money.'),
        ];
    }

    /**
     * @param  callable(ResearchDossier|null): bool  $isPossible
     */
    private function startAction(string $name, callable $isPossible, bool $newVersion): Action
    {
        return Action::make($name)
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize(fn (): bool => Gate::allows('create', ResearchDossier::class))
            ->visible(fn (): bool => $isPossible($this->latest()))
            ->requiresConfirmation()
            ->action(function (RequestResearch $research) use ($newVersion): void {
                try {
                    $research->handle($this->businessId, $newVersion);
                    Notification::make()->title('The research is in the queue.')->success()->send();
                } catch (ActionRefused $refused) {
                    Notification::make()->title($refused->getMessage())->danger()->persistent()->send();
                }
            });
    }

    private function business(): Business
    {
        return Business::query()->findOrFail($this->businessId);
    }

    private function latest(): ?ResearchDossier
    {
        return app(DossierRepository::class)->latestFor($this->businessId);
    }
}
