<?php

namespace Tests\Feature\FullFlow;

use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Ai\Models\AiMonthlySpend;
use Modules\Ai\Models\AiUsage;
use Modules\Audit\Models\AuditLog;
use Modules\Dashboard\Enums\DashboardPeriod;
use Modules\Dashboard\Services\Pipeline;
use Modules\Demo\Models\DemoVersion;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Proposal\Enums\ProposalState;
use Modules\Proposal\Filament\Resources\Proposals\Pages\ViewProposal;
use Modules\Proposal\Services\ProposalStates;
use Modules\Research\Models\OpportunityScore;
use Modules\Solution\Models\PriceCalculation;

/** One Excel file from the upload to a booked meeting (PILOT-001 to PILOT-011). */
class UploadToMeetingTest extends FullFlowTestCase
{
    public function test_an_excel_file_becomes_a_sent_proposal_and_a_meeting(): void
    {
        $this->upload([
            $this->dairy('Repair Dairy'),
            $this->dairy('Small Dairy', '9000000002', 'small.example'),
            $this->dairy('Another Name', '+91 90000 00001', 'other.example'),
            $this->dairy('Repair Dairy Farm', '9000000003', 'farm.example'),
            $this->dairy('Wrong Dairy', '12345', 'wrong.example'),
        ]);
        $this->work();

        $this->assertOnlyTheGoodRowsWereResearched();
        $this->assertThePriceIsRight();
        $this->assertTheDemoWasRepaired();
        $this->assertNothingIsSentWithoutApproval();

        $this->approve();
        $this->work();

        $this->assertTheClientGetsWhatWasApprovedAndNothingConfidential();
        $this->assertVisitsInterestAndMeetingComeBack();
        $this->assertTheAuditLogTellsTheStory();
        $this->assertTheAiMoneyAddsUp();
        $this->assertSame([0, 0], [$this->queued(), DB::table('failed_jobs')->count()]);
    }

    private function assertOnlyTheGoodRowsWereResearched(): void
    {
        $batch = LeadImportBatch::query()->sole();
        $this->assertSame([5, 2, 1, 1, 1], [$batch->total_count, $batch->added_count, $batch->duplicate_count, $batch->review_count, $batch->invalid_count]);
        $this->assertSame(
            ['Repair Dairy' => BusinessStatus::ProposalReady, 'Small Dairy' => BusinessStatus::NotQualified],
            Business::query()->orderBy('id')->pluck('status', 'business_name')->all(),
        );
        $this->assertSame([true, false], OpportunityScore::query()->orderByDesc('total')->pluck('is_qualified')->all());
        $this->assertSame(
            ['extract' => 2, 'research' => 2, 'score' => 2, 'solution' => 1, 'demo' => 1, 'demo_repair' => 1, 'proposal' => 1],
            array_replace(array_flip(['extract', 'research', 'score', 'solution', 'demo', 'demo_repair', 'proposal']), array_count_values($this->claude->asked)),
        );
        // People and prices never go to the AI.
        $this->assertDoesNotMatchRegularExpression('/Asha Patil|9000000001|3,?02,?000|2,?00,?000|1,?43,?000/', implode("\n", $this->claude->prompts));
    }

    /**
     * Cost: 200 x 400 + 40 x (350 + 300 + 500) + server 12,000 + WhatsApp 5,000 = 1,43,000.
     * Price: cost / 60% x 110% (medium) x 115% (high impact), up to the next thousand = 3,02,000.
     * Extra: 40 x 400 + 10 x 1,150 = 27,500, and the same way 58,000.
     */
    private function assertThePriceIsRight(): void
    {
        $price = PriceCalculation::query()->sole();
        $this->assertSame([1_43_000_00, 2_00_000_00, 3_02_000_00], [$price->cost_paise, $price->minimum_price_paise, $price->price_paise]);
        $this->assertSame([58_000_00], array_column($price->optional_modules, 'price_paise'));
        $this->assertSame($price->price_paise, array_sum(array_column($price->milestones, 'amount_paise')));

        $version = $this->proposal()->latestVersion;
        $this->assertSame([3_02_000_00, 3_60_000_00], [$version->essentials_price_paise, $version->plus_price_paise]);
    }

    private function assertTheDemoWasRepaired(): void
    {
        $versions = DemoVersion::query()->orderBy('version')->get();
        $this->assertSame([false, true], $versions->pluck('is_publishable')->all());
        $this->assertSame($versions[1]->id, $this->proposal()->latestVersion->demo_version_id);
    }

    private function assertNothingIsSentWithoutApproval(): void
    {
        $this->artisan('intentscore:pull')->assertSuccessful();
        $this->work();
        $this->assertSame([], $this->portal->received);
        $this->assertSame(ProposalState::WaitingForApproval, app(ProposalStates::class)->newest($this->proposal()));
        $this->get('/admin/dashboard')->assertOk()->assertSeeInOrder(['Proposals waiting for approval', '1']);
    }

    private function approve(): void
    {
        Livewire::test(ViewProposal::class, ['record' => $this->proposal()->id])
            ->callAction('approve')
            ->assertNotified('Approved. The proposal is being sent to the portal.');
    }

    private function assertTheClientGetsWhatWasApprovedAndNothingConfidential(): void
    {
        $this->assertCount(1, $this->portal->received);
        $sent = $this->portal->received[0];
        $id = $this->proposal()->id;
        $this->assertSame(
            ["proposal-{$id}", 'Repair Dairy', 3_02_000, 3_60_000, 'Asha Patil', '9000000001', 'Pune', '411038'],
            [$sent['external_id'], $sent['business_name'], $sent['essentials_price'], $sent['plus_price'], $sent['contact_name'], $sent['phone'], $sent['city'], $sent['pincode']],
        );
        $this->assertStringContainsString('₹3,02,000 for everything', $sent['personalized_message']);
        $this->assertStringContainsString('₹3,60,000 with all optional extras.', $sent['personalized_message']);
        $words = strip_tags((string) preg_replace('~<(style|script)\b.*?</\1>~s', '', $sent['html_page']));
        $this->assertStringContainsString('See how the morning round could look', $words);
        $this->assertStringNotContainsString('Rs 500', $words);
        $this->assertDoesNotMatchRegularExpression(
            '/margin|minimum price|1,?43,?000|2,?00,?000|2,?87,?000|2,?72,?000|320 hours|new_work|monthly bills|score|Staff may keep using/i',
            json_encode([...$sent, 'html_page' => $words], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
        $this->assertSame(BusinessStatus::ProposalSent, $this->business('Repair Dairy')->status);
        $this->get("/admin/proposals/{$id}")->assertOk()->assertSee(PilotPortal::ADDRESS.'/1/client');
    }

    private function assertVisitsInterestAndMeetingComeBack(): void
    {
        $externalId = "proposal-{$this->proposal()->id}";
        $this->portal->happens($externalId, 'page_opened');
        $this->portal->happens($externalId, 'meeting_booked', [
            'booking' => ['name' => 'Asha', 'whatsapp' => '+91 90000 00001', 'starts_at' => now()->addDay()->toIso8601String()],
        ]);
        $this->portal->numbers[$externalId] = [
            'intent_score' => 88, 'intent_level' => 'HIGH INTENT', 'visits' => 3, 'repeat_visits' => 2, 'active_seconds' => 95,
            'section_seconds' => ['pricing' => 60], 'cta_clicks' => 1, 'bookings' => [['name' => 'Asha']], 'last_activity_at' => now()->toIso8601String(),
        ];

        // A second run reads the same page again and must change nothing.
        $this->artisan('intentscore:pull')->assertSuccessful();
        $this->artisan('intentscore:pull')->assertSuccessful();

        $this->assertSame(BusinessStatus::MeetingBooked, $this->business('Repair Dairy')->status);
        $steps = app(Pipeline::class)->since(DashboardPeriod::startOfToday());
        $this->assertSame([
            'Businesses added' => 2, 'Researched' => 2, 'Qualified' => 1, 'Solution ready' => 1, 'Demo ready' => 1,
            'Proposal made' => 1, 'Proposal sent' => 1, 'Proposal opened' => 1, 'High interest' => 1, 'Meeting booked' => 1,
        ], array_column($steps, 'number', 'label'));
        $this->assertSame(['high_interest', 'meeting_booked'], DB::table('dashboard_alerts')->orderBy('kind')->pluck('kind')->all());
        $this->get('/admin/dashboard')->assertOk()->assertSee('Prepare the meeting about TK-0001')->assertSee('Meeting booked, new');
    }

    private function assertTheAuditLogTellsTheStory(): void
    {
        $people = AuditLog::query()->whereNotNull('user_id')->whereIn('action', ['imported', 'approved', 'sending_started'])->orderBy('id')->get();
        $this->assertSame(['imported', 'approved', 'sending_started'], $people->map(fn (AuditLog $entry): string => $entry->action->value)->all());
        $this->assertSame(
            ['Qualified', 'Solution ready', 'Demo ready', 'Proposal ready', 'Proposal sent', 'Proposal opened', 'Meeting booked'],
            AuditLog::query()->where('record_type', 'Business')->where('record_name', 'Repair Dairy')->orderBy('id')->get()->pluck('new_values.status')->all(),
        );
        // Every answer of the AI that was used names its run.
        $this->assertSame(
            AiUsage::query()->orderBy('id')->pluck('id')->all(),
            AuditLog::query()->where('action', 'made_by_ai')->get()->pluck('new_values.ai_run')->sort()->values()->all(),
        );
    }

    private function assertTheAiMoneyAddsUp(): void
    {
        $this->assertSame(10, AiUsage::query()->where('status', 'succeeded')->count());
        $this->assertSame((int) AiUsage::query()->sum('cost_nano_usd'), AiMonthlySpend::query()->sole()->spent_nano_usd);
    }
}
