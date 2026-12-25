<?php

namespace Modules\Dashboard\Filament\Pages;

use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Repositories\EngagementRepository;
use Modules\Dashboard\Services\ClientTimeline;
use Modules\Dashboard\Services\DashboardAccess;
use Modules\Dashboard\Support\ProposalName;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;

/** What the visitors of one sent proposal did. For roles with the proposals menu: it shows names and numbers. */
class ProposalEngagement extends Page
{
    protected static ?string $slug = 'engagement/{proposal}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'dashboard::engagement';

    #[Locked]
    public int $proposalId;

    public static function canAccess(): bool
    {
        return app(DashboardAccess::class)->allows(Area::Proposals);
    }

    /** @param  int|string  $proposal  The id in the Proposal module */
    public function mount(int|string $proposal): void
    {
        // Before the lookup, so nobody without the menu learns which proposals exist.
        abort_unless(static::canAccess(), 403);

        $id = filter_var($proposal, FILTER_VALIDATE_INT);
        abort_if($id === false || app(EngagementRepository::class)->find($id) === null, 404);

        $this->proposalId = $id;
    }

    public function getTitle(): string
    {
        return 'Engagement of '.ProposalName::of($this->proposal());
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return Dashboard::canAccess() ? [Dashboard::getUrl() => 'Dashboard', 'Engagement'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $proposal = $this->proposal();
        $engagement = app(EngagementRepository::class);
        $sections = $proposal->section_seconds ?? [];
        arsort($sections);

        return [
            'proposal' => $proposal,
            'timeline' => app(ClientTimeline::class)->of($proposal),
            'sections' => $sections,
            'meetings' => $engagement->events($proposal, EngagementEvent::MEETING_BOOKED),
            'clicks' => $engagement->events($proposal, EngagementRepository::CLICKS),
            'visits' => $engagement->events($proposal, EngagementRepository::PAGE_OPENED),
        ];
    }

    private function proposal(): SentProposal
    {
        return once(fn (): SentProposal => app(EngagementRepository::class)->find($this->proposalId) ?? abort(404));
    }
}
