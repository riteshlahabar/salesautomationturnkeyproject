<?php

namespace Tests\Feature\Dashboard;

use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Dashboard\Data\TimelineItem;
use Modules\Dashboard\Services\ClientTimeline;
use Modules\IntentScore\Models\SentProposal;
use Modules\Proposal\Actions\RecordResult;
use Modules\Proposal\Data\ResultInput;
use Modules\Proposal\Enums\LostReason;
use Modules\Proposal\Models\Proposal;
use Modules\Shared\Support\DisplayTime;

class ClientTimelineTest extends DashboardTestCase
{
    private SentProposal $sent;

    private Proposal $proposal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-20 05:00:00');
        $this->proposal = $this->proposal($this->business(createdAt: '2026-12-19 05:00:00'), [1 => 100_000]);
        $this->proposal->versions()->toBase()->update(['decided_by' => User::factory()->superAdministrator()->create(['name' => 'Meera'])->id]);
        $this->sent = $this->sentProposal($this->proposal->id, [1 => '2026-12-21 05:00:00']);
        $this->event($this->sent, 'page_opened', '2026-12-22 05:00:00');
        $this->event($this->sent, 'time_spent', '2026-12-22 05:01:00');
        $this->event($this->sent, 'whatsapp_clicked', '2026-12-22 05:02:00', ['label' => 'Chat', 'section' => 'footer']);
        $this->meeting($this->sent, '2026-12-26 05:30:00', ['occurred_at' => '2026-12-22 05:03:00']);
        $this->travelTo(self::NOW);
        $user = User::factory()->superAdministrator()->create(['name' => 'Ravi']);
        app(RecordResult::class)->handle($user, $this->proposal->id, ResultInput::won(20_000_000, 5_000_000));
    }

    public function test_everything_is_in_one_list_newest_first(): void
    {
        $this->signInAsSuperAdministrator();
        // Of another client, so not in the list.
        $this->sentProposal($this->proposal($this->business('Other'), [1 => 100])->id);

        $this->assertSame([
            ['25/12/2026 10:00 AM', 'Won', 'Deal value ₹2,00,000, advance received ₹50,000, saved by Ravi'],
            ['22/12/2026 10:33 AM', 'Meeting booked', 'For 26/12/2026 11:00 AM, Asha Patil'],
            ['22/12/2026 10:32 AM', 'Clicked: WhatsApp', 'Chat, footer'],
            ['22/12/2026 10:30 AM', 'Proposal opened', 'Version 1'],
            ['21/12/2026 10:30 AM', 'Proposal sent', 'Version 1'],
            ['20/12/2026 10:30 AM', 'Proposal approved', 'Version 1 by Meera'],
            ['20/12/2026 10:30 AM', 'Demo passed its test', 'Version 1'],
            ['20/12/2026 10:30 AM', 'Solution ready', 'Version 1'],
            ['20/12/2026 10:30 AM', 'Research finished', 'Version 1, score 70 of 100'],
            ['19/12/2026 10:30 AM', 'Business added', 'Asha Dairy'],
        ], $this->rows());

        $this->get("/admin/engagement/{$this->proposal->id}")->assertOk()
            ->assertSeeInOrder(['Timeline', 'Won', 'Meeting booked', 'Clicked: WhatsApp', 'Business added']);
    }

    public function test_each_step_needs_the_menu_of_its_module(): void
    {
        $steps = [
            Menu::Businesses->value => 'Business added',
            Menu::Research->value => 'Research finished',
            Menu::Solutions->value => 'Solution ready',
            Menu::Demos->value => 'Demo passed its test',
        ];

        foreach ($steps as $menu => $title) {
            $this->signInWithMenus(Menu::Proposals, Menu::from($menu));
            $page = $this->get("/admin/engagement/{$this->proposal->id}")->assertOk()->assertSee(['Proposal approved', $title]);
            $page->assertDontSee(array_values(array_diff($steps, [$title])));
        }

        $this->signInWithMenus(Menu::Businesses, Menu::Research);
        $this->get("/admin/engagement/{$this->proposal->id}")->assertForbidden();
        $this->assertSame([], array_intersect($this->titles(), ['Proposal sent', 'Won', 'Meeting booked']));
    }

    public function test_texts_of_visitors_and_people_are_escaped(): void
    {
        $user = $this->signInAsSuperAdministrator();
        $bad = '<script>alert(1)</script>';
        $this->event($this->sent, 'cta_clicked', values: ['label' => "Label{$bad}", 'section' => "Part{$bad}"]);
        $this->meeting($this->sent, null, ['booking_name' => "Name{$bad}"]);
        app(RecordResult::class)->handle($user, $this->proposal->id, ResultInput::lost(LostReason::Other, "Note{$bad}"));

        $this->get("/admin/engagement/{$this->proposal->id}")->assertOk()
            ->assertDontSee($bad, false)
            ->assertSee(["Label{$bad}, Part{$bad}", "Time not known, Name{$bad}", "Other reason, Note{$bad}"]);
    }

    public function test_many_visits_never_push_the_other_steps_out(): void
    {
        $this->signInAsSuperAdministrator();

        foreach (range(1, ClientTimeline::MOST_EVENTS) as $ignored) {
            $this->event($this->sent, 'page_opened');
        }

        $titles = array_count_values($this->titles());

        $this->assertSame(ClientTimeline::MOST_EVENTS, $titles['Proposal opened']);
        $this->assertArrayNotHasKey('Meeting booked', $titles);
        $this->assertSame([1, 1, 1], [$titles['Business added'], $titles['Proposal sent'], $titles['Won']]);
    }

    /** @return list<array{string, string, string}> */
    private function rows(): array
    {
        return array_map(fn (TimelineItem $item): array => [
            DisplayTime::format($item->time), $item->title, $item->detail,
        ], app(ClientTimeline::class)->of($this->sent));
    }

    /** @return list<string> */
    private function titles(): array
    {
        return array_column(app(ClientTimeline::class)->of($this->sent), 'title');
    }
}
