<?php

namespace Tests\Feature\Dashboard;

use DateTimeInterface;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Models\Demo;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\Leads\Models\Business;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\Proposal;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\CalculationKind;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\PriceCalculation;
use Modules\Solution\Models\Solution;
use Tests\PanelTestCase;

abstract class DashboardTestCase extends PanelTestCase
{
    protected const string PATH = '/admin/dashboard';

    /** 25/12/2026 at 10:00 AM in India. */
    protected const string NOW = '2026-12-25 04:30:00';

    private int $events = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(self::NOW);
        config(['ai.monthly_limit_usd_cents' => 1000]);
    }

    /** Created without BusinessAdded, so no research starts. */
    protected function business(string $name = 'Asha Dairy', string $createdAt = self::NOW, bool $isActive = true): Business
    {
        return Business::factory()->create(['business_name' => $name, 'created_at' => $createdAt, 'is_active' => $isActive]);
    }

    protected function research(Business $business, DossierStatus $status = DossierStatus::Completed, ?string $completedAt = self::NOW, int $version = 1, ?int $score = null): ResearchDossier
    {
        $dossier = ResearchDossier::create([
            'business_id' => $business->id,
            'version' => $version,
            'status' => $status,
            'limitations' => [],
            'completed_at' => $completedAt,
        ]);

        if ($score !== null) {
            $dossier->score()->create([
                'total' => $score,
                'category' => 'strong',
                'confidence' => 'high',
                'explanation' => 'Orders are written in a book.',
                'next_action' => 'Prepare a solution and a price.',
                'is_qualified' => $score >= 60,
                'dimensions' => [],
            ]);
        }

        return $dossier;
    }

    /** @param  array<string, mixed>  $values */
    protected function solution(ResearchDossier $dossier, SolutionStatus $status = SolutionStatus::Ready, array $values = []): Solution
    {
        return Solution::create([
            'business_id' => $dossier->business_id,
            'dossier_id' => $dossier->id,
            'version' => $dossier->version,
            'status' => $status,
            'announced_at' => $status === SolutionStatus::Ready ? now() : null,
            ...$values,
        ]);
    }

    protected function demo(Solution $solution, DemoStatus $status = DemoStatus::Ready): Demo
    {
        $demo = Demo::create(['solution_id' => $solution->id, 'business_id' => $solution->business_id, 'status' => $status, 'round' => 1]);

        if ($status === DemoStatus::Ready) {
            $demo->versions()->create(['version' => 1, 'round' => 1, 'repair_attempt' => 0, 'content' => [], 'is_publishable' => true])
                ->tests()->create(['checker_version' => '1', 'critical_count' => 0, 'warning_count' => 0, 'findings' => [], 'is_publishable' => true]);
        }

        return $demo;
    }

    protected function price(Solution $solution, int $rupees, string $name = 'CRM / ERP'): PriceCalculation
    {
        $minimum = MinimumPrice::query()->firstOrCreate(['solution' => $name], ['minimum_price_paise' => 100]);

        return $solution->calculations()->create([
            'kind' => CalculationKind::Calculated,
            'price_paise' => $rupees * 100,
            'target_close_paise' => $rupees * 100,
            'negotiation_low_paise' => $rupees * 100,
            'minimum_price_id' => $minimum->id,
            'minimum_price_paise' => 100,
            'cost_paise' => 7_777_700,
            'gross_margin_paise' => 6_666_600,
            'gross_margin_basis_points' => 4152,
            'cost_parts' => [],
            'milestones' => [],
            'optional_modules' => [],
            'assumptions' => [],
            'settings' => [],
        ]);
    }

    /**
     * A business with everything up to its proposal.
     *
     * @param  array<int, int>  $rupees  Version => main price
     */
    protected function proposal(Business $business, array $rupees, string $solution = 'CRM / ERP'): Proposal
    {
        $offered = $this->solution($this->research($business, completedAt: now()->toDateTimeString(), score: 70));
        $this->price($offered, 999, $solution);
        $demo = $this->demo($offered);
        $proposal = Proposal::create(['business_id' => $business->id]);

        foreach ($rupees as $version => $price) {
            $proposal->versions()->create([
                'version' => $version,
                'status' => VersionStatus::Approved,
                'solution_id' => $offered->id,
                'demo_version_id' => $demo->versions()->sole()->id,
                'offer' => [],
                'details' => [],
                'essentials_price_paise' => $price * 100,
                'plus_price_paise' => $price * 200,
                'content' => [],
                'fields' => [],
                'decided_at' => now(),
            ]);
        }

        return $proposal;
    }

    /**
     * @param  array<int, string>  $versions  Version => time it was sent
     * @param  array<string, mixed>  $values
     */
    protected function sentProposal(int $proposalId, array $versions = [1 => self::NOW], array $values = []): SentProposal
    {
        $proposal = SentProposal::create([
            'proposal_id' => $proposalId,
            'external_id' => "proposal-{$proposalId}",
            'reference' => $versions === [] ? null : "TK-{$proposalId}",
            ...$values,
        ]);

        foreach ($versions as $version => $sentAt) {
            $proposal->versions()->create(['version' => $version, 'sent_at' => $sentAt]);
        }

        return $proposal;
    }

    /** @param  array<string, mixed>  $values */
    protected function event(SentProposal $proposal, string $type, DateTimeInterface|string $occurredAt = self::NOW, array $values = []): EngagementEvent
    {
        return $proposal->events()->create([
            'portal_event_id' => 'event-'.(++$this->events),
            'version' => 1,
            'type' => $type,
            'occurred_at' => $occurredAt,
            ...$values,
        ]);
    }

    /** @param  array<string, mixed>  $values */
    protected function meeting(SentProposal $proposal, ?string $startsAt, array $values = []): EngagementEvent
    {
        return $this->event($proposal, EngagementEvent::MEETING_BOOKED, values: [
            'booking_name' => 'Asha Patil',
            'booking_whatsapp' => '+919876543210',
            'booking_starts_at' => $startsAt,
            ...$values,
        ]);
    }
}
