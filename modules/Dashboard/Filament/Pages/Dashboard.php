<?php

namespace Modules\Dashboard\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Dashboard\Actions\MarkAlertsRead;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Enums\DashboardPeriod;
use Modules\Dashboard\Repositories\AlertRepository;
use Modules\Dashboard\Repositories\EngagementRepository;
use Modules\Dashboard\Services\AiSpending;
use Modules\Dashboard\Services\CurrentWork;
use Modules\Dashboard\Services\DashboardAccess;
use Modules\Dashboard\Services\Links;
use Modules\Dashboard\Services\NextActions;
use Modules\Dashboard\Services\OpportunityOverview;
use Modules\Dashboard\Services\Pipeline;
use Modules\Dashboard\Services\Sales;

/** The first page after signing in. Read only, apart from marking alerts as read. */
class Dashboard extends Page
{
    private const int LIST_LENGTH = 8;

    protected static ?string $slug = 'dashboard';

    protected string $view = 'dashboard::dashboard';

    #[Url]
    public string $period = DashboardPeriod::Today->value;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->canUseMenu(Menu::Dashboard);
    }

    public static function getNavigationLabel(): string
    {
        return Menu::Dashboard->label();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Menu::Dashboard->icon();
    }

    public static function getNavigationSort(): ?int
    {
        return Menu::Dashboard->sort();
    }

    /** Alerts this user has not read yet. */
    public static function getNavigationBadge(): ?string
    {
        $unread = app(DashboardAccess::class)->allows(Area::Proposals)
            ? app(AlertRepository::class)->countUnread(auth()->id())
            : 0;

        return $unread === 0 ? null : (string) $unread;
    }

    public function getTitle(): string
    {
        return Menu::Dashboard->label();
    }

    public function markAlertRead(int $alertId, MarkAlertsRead $action): void
    {
        $action->one($this->alertReader(), $alertId);
    }

    public function markAllAlertsRead(int $newestSeenId, MarkAlertsRead $action): void
    {
        $action->allUpTo($this->alertReader(), $newestSeenId);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $period = DashboardPeriod::tryFrom($this->period) ?? DashboardPeriod::Today;
        $ai = app(AiSpending::class)->thisMonth();
        $pipeline = app(Pipeline::class);
        $yesterday = DashboardPeriod::yesterday();

        return [
            'selected' => $period,
            'steps' => $pipeline->since($period->start()),
            'happened' => $pipeline->since($yesterday),
            'uploads' => $pipeline->uploads($yesterday),
            'yesterday' => $yesterday,
            'actions' => app(NextActions::class)->list($ai),
            'work' => app(CurrentWork::class)->now(),
            'ai' => $ai,
            'links' => app(Links::class),
            'opportunities' => app(OpportunityOverview::class)->now(),
            'opportunitiesWithoutSent' => app(OpportunityOverview::class)->hidesSent(),
            ...$this->proposalData($period),
        ];
    }

    /** @return array<string, mixed> Null for users without the proposals menu */
    private function proposalData(DashboardPeriod $period): array
    {
        if (! app(DashboardAccess::class)->allows(Area::Proposals)) {
            return ['alerts' => null, 'visits' => null, 'meetings' => null, 'value' => null, 'results' => null];
        }

        $proposals = app(EngagementRepository::class);
        $sales = app(Sales::class);

        return [
            'alerts' => app(AlertRepository::class)->newestFor(auth()->id()),
            'visits' => $proposals->lastVisited(self::LIST_LENGTH),
            'value' => $sales->value($period->start()),
            'results' => $sales->results($period->start()),
            'meetings' => $proposals->meetingsFrom(DashboardPeriod::startOfToday()->utc(), self::LIST_LENGTH),
        ];
    }

    private function alertReader(): User
    {
        abort_unless(app(DashboardAccess::class)->allows(Area::Proposals), 403);

        return auth()->user();
    }
}
