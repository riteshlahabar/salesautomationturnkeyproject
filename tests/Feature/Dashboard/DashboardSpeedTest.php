<?php

namespace Tests\Feature\Dashboard;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Dashboard\Enums\AlertKind;
use Modules\Dashboard\Models\Alert;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoTest;
use Modules\Demo\Models\DemoVersion;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\IntentScore\Models\SentVersion;
use Modules\Leads\Models\Business;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalResult;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Research\Models\OpportunityScore;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Solution\Models\PriceCalculation;
use Modules\Solution\Models\Solution;

class DashboardSpeedTest extends DashboardTestCase
{
    private const int MANY = 3000;

    public function test_the_number_of_queries_stays_the_same_as_the_data_grows(): void
    {
        $this->signInAsSuperAdministrator();
        $this->fill(1, 10);
        $this->get(self::PATH)->assertOk();

        $few = $this->queries(self::PATH);
        $fewOfOne = $this->queries('/admin/engagement/1');
        $this->fill(11, self::MANY);

        $this->assertSame($few, $this->queries(self::PATH));
        $this->assertSame($fewOfOne, $this->queries('/admin/engagement/1'));
        $this->assertLessThanOrEqual(70, $few);
        $this->get(self::PATH)->assertSee(number_format(self::MANY));
    }

    private function queries(string $path): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($path)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /** Everything from the business to the result for each number. */
    private function fill(int $first, int $last): void
    {
        $minimumPriceId = MinimumPrice::query()->firstOrCreate(['solution' => 'Website'], ['minimum_price_paise' => 100])->id;
        $times = ['created_at' => now(), 'updated_at' => now()];

        foreach (array_chunk(range($first, $last), 500) as $ids) {
            $rows = fn (callable $row): array => array_map(fn (int $id): array => [...$row($id), ...$times], $ids);

            Business::query()->insert($rows(fn (int $id): array => ['id' => $id, 'business_name' => "Business {$id}", 'mobile' => (string) (9_000_000_000 + $id), 'city_village' => 'Pune', 'business_type' => "Type {$id}"]));
            ResearchDossier::query()->insert($rows(fn (int $id): array => ['id' => $id, 'business_id' => $id, 'version' => 1, 'status' => $id % 2 ? 'completed' : 'failed', 'limitations' => '[]', 'completed_at' => now()]));
            OpportunityScore::query()->insert($rows(fn (int $id): array => ['dossier_id' => $id, 'total' => $id % 101, 'category' => 'strong', 'confidence' => 'high', 'explanation' => 'Good.', 'next_action' => 'Go on.', 'is_qualified' => true, 'dimensions' => '[]']));
            Solution::query()->insert($rows(fn (int $id): array => ['id' => $id, 'business_id' => $id, 'dossier_id' => $id, 'version' => 1, 'status' => $id % 2 ? 'ready' : 'needs_person', 'announced_at' => now(), 'needs' => '[]', 'impacts' => '[]', 'risks' => '[]', 'assumptions' => '[]', 'flags' => '[]', 'minimum_price_ids' => '[]']));
            Demo::query()->insert($rows(fn (int $id): array => ['id' => $id, 'solution_id' => $id, 'business_id' => $id, 'status' => $id % 2 ? 'ready' : 'blocked']));
            DemoVersion::query()->insert($rows(fn (int $id): array => ['id' => $id, 'public_id' => (string) Str::uuid(), 'demo_id' => $id, 'version' => 1, 'round' => 1, 'repair_attempt' => 0, 'content' => '[]', 'is_publishable' => true]));
            DemoTest::query()->insert($rows(fn (int $id): array => ['demo_version_id' => $id, 'checker_version' => '1', 'critical_count' => 0, 'warning_count' => 0, 'findings' => '[]', 'is_publishable' => true]));
            TechnologyOpportunity::query()->insert($rows(fn (int $id): array => ['dossier_id' => $id, 'category' => OpportunityCategory::cases()[$id % 16]->value, 'title' => 'Orders', 'description' => 'Orders', 'rationale' => 'Book', 'impact' => 'Time', 'kind' => 'inference', 'confidence' => 'high', 'evidence_claim_ids' => '[]']));
            PriceCalculation::query()->insert(array_map(fn (int $id): array => ['solution_id' => $id, 'kind' => 'calculated', 'price_paise' => $id * 100, 'target_close_paise' => 1, 'negotiation_low_paise' => 1, 'minimum_price_id' => $minimumPriceId, 'minimum_price_paise' => 1, 'cost_paise' => 1, 'gross_margin_paise' => 1, 'gross_margin_basis_points' => 1, 'cost_parts' => '[]', 'milestones' => '[]', 'optional_modules' => '[]', 'assumptions' => '[]', 'settings' => '[]', 'created_at' => now()], $ids));
            Proposal::query()->insert($rows(fn (int $id): array => ['id' => $id, 'business_id' => $id]));
            ProposalVersion::query()->insert($rows(fn (int $id): array => ['proposal_id' => $id, 'version' => 1, 'status' => 'approved', 'solution_id' => $id, 'demo_version_id' => $id, 'offer' => '[]', 'details' => '[]', 'essentials_price_paise' => $id * 100, 'plus_price_paise' => $id * 100, 'content' => '[]', 'fields' => '[]', 'decided_by' => auth()->id(), 'decided_at' => now()]));
            ProposalResult::query()->insert($rows(fn (int $id): array => ['proposal_id' => $id, 'outcome' => $id % 2 ? 'won' : 'lost', 'deal_value_paise' => $id % 2 ? 100 : null, 'advance_paise' => $id % 2 ? 50 : null, 'lost_reason' => $id % 2 ? null : 'not_now', 'decided_at' => now(), 'recorded_by' => auth()->id()]));
            SentProposal::query()->insert($rows(fn (int $id): array => ['id' => $id, 'proposal_id' => $id, 'external_id' => "proposal-{$id}", 'visits' => $id % 3, 'last_activity_at' => now(), 'intent_level' => 'HIGH INTENT', 'failure_reason' => $id % 5 ? null : 'No connection.']));
            SentVersion::query()->insert(array_map(fn (int $id): array => ['sent_proposal_id' => $id, 'version' => 1, 'sent_at' => now()], $ids));
            EngagementEvent::query()->insert($rows(fn (int $id): array => ['id' => $id, 'sent_proposal_id' => $id, 'portal_event_id' => "booking-{$id}", 'type' => EngagementEvent::MEETING_BOOKED, 'booking_name' => 'Asha', 'booking_starts_at' => now()->addHour(), 'occurred_at' => now()]));
            Alert::query()->insert($rows(fn (int $id): array => ['kind' => AlertKind::MeetingBooked->value, 'unique_key' => "meeting_booked:{$id}", 'proposal_id' => $id, 'engagement_event_id' => $id]));
        }
    }
}
