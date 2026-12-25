<?php

namespace Modules\Proposal\Filament\Resources\Proposals\Pages;

use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
use Modules\Proposal\Filament\Resources\Proposals\ProposalActions;
use Modules\Proposal\Filament\Resources\Proposals\ProposalResource;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Proposal\Services\Freshness;
use Modules\Proposal\Services\ProposalChecker;
use Modules\Proposal\Services\ProposalStates;

/** One version of a proposal, exactly as it is or will be sent. Without a number it is the newest. */
class ViewProposal extends Page
{
    protected static string $resource = ProposalResource::class;

    protected static ?string $breadcrumb = 'View';

    protected string $view = 'proposal::view-proposal';

    /** The version on the screen, so nobody can approve one they have not seen. */
    #[Locked]
    public int $versionId;

    public function mount(int|string $record, int|string|null $version = null): void
    {
        // Before the lookup, so nobody without the menu learns which proposals exist.
        static::authorizeResourceAccess();

        $proposal = Proposal::query()->find($this->number($record)) ?? abort(404);
        $shown = $version === null
            ? $proposal->latestVersion
            : app(ProposalRepository::class)->version($proposal->id, $this->number($version));

        $this->versionId = $shown->id ?? abort(404);
    }

    public function getTitle(): string
    {
        return $this->version()->proposal->business->business_name;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $version = $this->version();
        $state = app(ProposalStates::class)->of($version);

        return [
            'version' => $version,
            'proposal' => $version->proposal,
            'state' => $state,
            'change' => $state->isBeforeSending() ? app(Freshness::class)->problem($version) : null,
            'checks' => $state->isBeforeSending() ? app(ProposalChecker::class)->run($version) : [],
            'sending' => app(ProposalStates::class)->sending($version),
            'content' => $version->writtenContent(),
            'claims' => app(ProposalRepository::class)->claims($version->solution_id),
            'versions' => $version->proposal->versions()->with('decider')->orderByDesc('version')->get(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return ProposalActions::make(fn (): ProposalVersion => $this->version());
    }

    private function version(): ProposalVersion
    {
        return ProposalVersion::query()
            ->with(['proposal.business', 'proposal.latestVersion', 'proposal.sent.versions', 'decider'])
            ->findOrFail($this->versionId);
    }

    /** Never larger than the database takes. */
    private function number(int|string $value): int
    {
        return filter_var($value, FILTER_VALIDATE_INT) ?: abort(404);
    }
}
