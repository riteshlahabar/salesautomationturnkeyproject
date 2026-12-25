<?php

namespace Modules\Dashboard\Services;

use DateTimeInterface;
use Modules\Dashboard\Data\Count;
use Modules\Dashboard\Data\UploadTotals;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Repositories\PipelineRepository;

/** From an uploaded business to a booked meeting: what reached each step since a time. */
class Pipeline
{
    public function __construct(
        private readonly PipelineRepository $numbers,
        private readonly DashboardAccess $access,
        private readonly Links $links,
    ) {}

    /** @return list<Count> Only the steps this user may see */
    public function since(DateTimeInterface $from): array
    {
        $steps = [];

        if ($this->access->allows(Area::Businesses)) {
            $steps[] = $this->step('Businesses added', $this->numbers->businesses($from), Area::Businesses);
        }

        if ($this->access->allows(Area::Research)) {
            $steps[] = $this->step('Researched', $this->numbers->researched($from), Area::Research);
            $steps[] = $this->step('Qualified', $this->numbers->qualified($from), Area::Research);
        }

        if ($this->access->allows(Area::Solutions)) {
            $steps[] = $this->step('Solution ready', $this->numbers->solutions($from), Area::Solutions);
        }

        if ($this->access->allows(Area::Demos)) {
            $steps[] = $this->step('Demo ready', $this->numbers->demos($from), Area::Demos);
        }

        if ($this->access->allows(Area::Proposals)) {
            $steps[] = $this->step('Proposal made', $this->numbers->proposalsMade($from), Area::Proposals);
            $steps[] = $this->step('Proposal sent', $this->numbers->proposalsSent($from), Area::Proposals);
            $steps[] = $this->step('Proposal opened', $this->numbers->proposalsOpened($from), Area::Proposals);
            $steps[] = $this->step('High interest', $this->numbers->highInterest($from), Area::Proposals);
            $steps[] = $this->step('Meeting booked', $this->numbers->proposalsWithMeeting($from), Area::Proposals);
        }

        return $steps;
    }

    public function uploads(DateTimeInterface $from): ?UploadTotals
    {
        return $this->access->allows(Area::Businesses) ? $this->numbers->uploads($from) : null;
    }

    private function step(string $label, int $number, Area $area): Count
    {
        return new Count($label, $number, $this->links->list($area));
    }
}
