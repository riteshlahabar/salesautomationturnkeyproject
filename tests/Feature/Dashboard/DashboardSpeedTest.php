<?php

namespace Tests\Feature\Dashboard;

use Illuminate\Support\Facades\DB;
use Modules\Dashboard\Enums\AlertKind;
use Modules\Dashboard\Models\Alert;
use Modules\Demo\Models\Demo;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\Leads\Models\Business;
use Modules\Research\Models\OpportunityScore;
use Modules\Research\Models\ResearchDossier;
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
        $this->assertLessThanOrEqual(60, $few);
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

    /** Business, research, solution, demo, proposal, visit, meeting and alert for each number. */
    private function fill(int $first, int $last): void
    {
        $times = ['created_at' => now(), 'updated_at' => now()];

        foreach (array_chunk(range($first, $last), 500) as $ids) {
            $rows = fn (callable $row): array => array_map(fn (int $id): array => [...$row($id), ...$times], $ids);

            Business::query()->insert($rows(fn (int $id): array => ['id' => $id, 'business_name' => "Business {$id}", 'mobile' => (string) (9_000_000_000 + $id), 'city_village' => 'Pune']));
            ResearchDossier::query()->insert($rows(fn (int $id): array => ['id' => $id, 'business_id' => $id, 'version' => 1, 'status' => $id % 2 ? 'completed' : 'failed', 'limitations' => '[]', 'completed_at' => now()]));
            OpportunityScore::query()->insert($rows(fn (int $id): array => ['dossier_id' => $id, 'total' => $id % 101, 'category' => 'strong', 'confidence' => 'high', 'explanation' => 'Good.', 'next_action' => 'Go on.', 'is_qualified' => true, 'dimensions' => '[]']));
            Solution::query()->insert($rows(fn (int $id): array => ['id' => $id, 'business_id' => $id, 'dossier_id' => $id, 'version' => 1, 'status' => $id % 2 ? 'ready' : 'needs_person', 'announced_at' => now(), 'needs' => '[]', 'impacts' => '[]', 'risks' => '[]', 'assumptions' => '[]', 'flags' => '[]', 'minimum_price_ids' => '[]']));
            Demo::query()->insert($rows(fn (int $id): array => ['id' => $id, 'solution_id' => $id, 'business_id' => $id, 'status' => $id % 2 ? 'ready' : 'blocked']));
            SentProposal::query()->insert($rows(fn (int $id): array => ['id' => $id, 'proposal_id' => $id, 'external_id' => "proposal-{$id}", 'visits' => $id % 3, 'last_activity_at' => now(), 'intent_level' => 'HIGH INTENT', 'failure_reason' => $id % 5 ? null : 'No connection.']));
            EngagementEvent::query()->insert($rows(fn (int $id): array => ['id' => $id, 'sent_proposal_id' => $id, 'portal_event_id' => "booking-{$id}", 'type' => EngagementEvent::MEETING_BOOKED, 'booking_name' => 'Asha', 'booking_starts_at' => now()->addHour(), 'occurred_at' => now()]));
            Alert::query()->insert($rows(fn (int $id): array => ['kind' => AlertKind::MeetingBooked->value, 'unique_key' => "meeting_booked:{$id}", 'proposal_id' => $id, 'engagement_event_id' => $id]));
        }
    }
}
