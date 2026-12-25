<?php

namespace Modules\Dashboard\Services;

use Modules\Dashboard\Data\Count;
use Modules\Dashboard\Data\WorkInHand;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Repositories\EngagementRepository;
use Modules\Dashboard\Repositories\WorkRepository;
use Modules\Demo\Enums\DemoStatus;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Research\Enums\DossierStatus;
use Modules\Solution\Enums\SolutionStatus;

/** What the app is busy with now, and what stands still until a person does something. */
class CurrentWork
{
    public function __construct(
        private readonly WorkRepository $work,
        private readonly EngagementRepository $sent,
        private readonly DashboardAccess $access,
        private readonly Links $links,
    ) {}

    public function now(): WorkInHand
    {
        $waiting = [];
        $running = [];

        if ($this->access->allows(Area::Businesses)) {
            $waiting[] = new Count('Uploaded rows to review', $this->work->rowsToReview(), $this->links->uploads());
        }

        if ($this->access->allows(Area::Research)) {
            $waiting[] = $this->research('Research failed', DossierStatus::Failed);
            $running[] = $this->research('Research', DossierStatus::Running);
        }

        if ($this->access->allows(Area::Solutions)) {
            $waiting[] = $this->solutions('Solutions that need a decision', SolutionStatus::NeedsPerson);
            $waiting[] = $this->solutions('Solutions failed', SolutionStatus::Failed);
            $running[] = $this->solutions('Solutions', SolutionStatus::Designing);
        }

        if ($this->access->allows(Area::Demos)) {
            $waiting[] = $this->demos('Demos blocked by their test', DemoStatus::Blocked);
            $waiting[] = $this->demos('Demos failed', DemoStatus::Failed);
            $running[] = $this->demos('Demos', DemoStatus::Running);
        }

        if ($this->access->allows(Area::Proposals)) {
            $waiting[] = $this->proposals('Proposals waiting for approval', VersionStatus::Waiting);
            $waiting[] = $this->proposals('Proposals not written because of a problem', VersionStatus::Failed);
            $waiting[] = new Count('Proposals not sent because of a problem', $this->sent->countFailedSendings(), $this->links->list(Area::Proposals));
        }

        return new WorkInHand($waiting, $running);
    }

    private function research(string $label, DossierStatus $status): Count
    {
        return new Count($label, $this->work->research($status), $this->links->list(Area::Research, $status->value));
    }

    private function solutions(string $label, SolutionStatus $status): Count
    {
        return new Count($label, $this->work->solutions($status), $this->links->list(Area::Solutions, $status->value));
    }

    private function demos(string $label, DemoStatus $status): Count
    {
        return new Count($label, $this->work->demos($status), $this->links->list(Area::Demos, $status->value));
    }

    private function proposals(string $label, VersionStatus $status): Count
    {
        return new Count($label, $this->work->proposals($status), $this->links->list(Area::Proposals, $status->value));
    }
}
