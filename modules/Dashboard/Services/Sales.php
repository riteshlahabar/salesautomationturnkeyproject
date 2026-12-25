<?php

namespace Modules\Dashboard\Services;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Modules\Dashboard\Data\ProposalValue;
use Modules\Dashboard\Data\Results;
use Modules\Dashboard\Enums\DashboardPeriod;
use Modules\Dashboard\Repositories\SalesRepository;
use Modules\Dashboard\Support\TopCounts;
use Modules\Proposal\Enums\ProposalOutcome;
use Modules\Proposal\Models\ProposalResult;

/** What the proposals are worth and how they ended. Ask for the rights before using it. */
class Sales
{
    public function __construct(private readonly SalesRepository $sales) {}

    /** @param  DateTimeInterface  $from  Not later than the start of today */
    public function value(DateTimeInterface $from): ProposalValue
    {
        $sendings = $this->sales->firstSendings($from);
        $startOfToday = DashboardPeriod::startOfToday();

        return new ProposalValue(
            (int) $sendings->filter(fn (object $sending): bool => $startOfToday->lte(Carbon::parse($sending->sent_at, 'UTC')))->sum('essentials_price_paise'),
            config('dashboard.daily_target_rupees') * 100,
            (int) $sendings->sum('essentials_price_paise'),
            TopCounts::of($sendings->map(fn (object $sending): array => [$sending->business_type, $sending->essentials_price_paise]), 'No business type'),
            TopCounts::of($sendings->map(fn (object $sending): array => [$sending->solution, $sending->essentials_price_paise]), 'Not known'),
        );
    }

    public function results(DateTimeInterface $from): Results
    {
        [$won, $lost] = $this->sales->results($from)->partition('outcome', ProposalOutcome::Won);

        return new Results(
            $won->count(),
            (int) $won->sum('deal_value_paise'),
            (int) $won->sum('advance_paise'),
            $lost->count(),
            TopCounts::of($lost->map(fn (ProposalResult $result): array => [$result->lost_reason->getLabel(), 1]), 'Not known'),
        );
    }
}
