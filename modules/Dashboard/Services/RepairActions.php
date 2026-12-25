<?php

namespace Modules\Dashboard\Services;

use Illuminate\Support\Str;
use Modules\Dashboard\Data\AiMonth;
use Modules\Dashboard\Data\NextAction;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Enums\DashboardPeriod;
use Modules\Dashboard\Repositories\WorkRepository;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Models\Demo;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;

/** Actions that get stopped work going again, and new chances to look at. Ask for the rights before using it. */
class RepairActions
{
    private const int OF_EACH_KIND = 3;

    private const int LONGEST_REASON = 250;

    public function __construct(
        private readonly WorkRepository $work,
        private readonly Links $links,
    ) {}

    /** @return list<NextAction> */
    public function aiLimit(?AiMonth $ai): array
    {
        return match (true) {
            $ai === null => [],
            $ai->limit === null => [new NextAction('Set the monthly AI limit', 'No limit is set, so no AI work is done.')],
            $ai->isNearlyFull() => [new NextAction(
                'Check the monthly AI limit',
                AiMonth::dollars($ai->spent).' of '.AiMonth::dollars($ai->limit).' is used. At the limit all AI work stops.',
            )],
            default => [],
        };
    }

    /** @return list<NextAction> */
    public function solutions(): array
    {
        return $this->work->stoppedSolutions(self::OF_EACH_KIND)
            ->map(fn (Solution $solution): NextAction => new NextAction(
                $solution->status === SolutionStatus::NeedsPerson
                    ? "Decide about the solution for {$solution->business->business_name}"
                    : "Start the solution for {$solution->business->business_name} again",
                $this->reason($solution->status_reason, 'It stopped without a reason.'),
                $this->links->list(Area::Solutions),
            ))
            ->all();
    }

    /** @return list<NextAction> */
    public function demos(): array
    {
        return $this->work->stoppedDemos(self::OF_EACH_KIND)
            ->map(fn (Demo $demo): NextAction => new NextAction(
                $demo->status === DemoStatus::Blocked
                    ? "Check the demo for {$demo->business->business_name}"
                    : "Start the demo for {$demo->business->business_name} again",
                $this->reason($demo->failure_reason, $demo->status === DemoStatus::Blocked
                    ? 'Its test still finds serious faults after the last repair, so it cannot be sent.'
                    : 'It stopped without a reason.'),
                $this->links->list(Area::Demos),
            ))
            ->all();
    }

    /** @return list<NextAction> */
    public function reviewRows(): array
    {
        $upload = $this->work->uploadToReview();

        return $upload === null ? [] : [new NextAction(
            'Review the uploaded rows that could be duplicates',
            'These businesses are not added until you decide. This opens the oldest upload.',
            $this->links->uploadRows($upload, ImportRowStatus::Review->value),
        )];
    }

    /** @return list<NextAction> */
    public function research(): array
    {
        $failed = $this->work->research(DossierStatus::Failed);

        return $failed === 0 ? [] : [new NextAction(
            'Continue the research that failed',
            "Research stopped for {$failed} ".Str::plural('business', $failed).', so no solution can be made.',
            $this->links->list(Area::Research, DossierStatus::Failed->value),
        )];
    }

    /** @return list<NextAction> */
    public function opportunities(): array
    {
        return $this->work->bestNewOpportunities(DashboardPeriod::yesterday(), self::OF_EACH_KIND)
            ->map(fn (ResearchDossier $dossier): NextAction => new NextAction(
                "Read the research of {$dossier->business->business_name}",
                $this->reason("New and qualified, score {$dossier->score->total} of 100. {$dossier->score->explanation}"),
                $this->links->research($dossier->business_id),
            ))
            ->all();
    }

    private function reason(?string $text, string $otherwise = ''): string
    {
        return Str::limit(filled($text) ? $text : $otherwise, self::LONGEST_REASON);
    }
}
