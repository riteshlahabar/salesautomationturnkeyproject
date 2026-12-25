<?php

namespace Tests\Feature\Dashboard;

use Modules\Access\Menus\Menu;
use Modules\Dashboard\Data\Count;
use Modules\Dashboard\Services\OpportunityOverview;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\SolutionStatus;

class OpportunityTest extends DashboardTestCase
{
    public function test_only_the_newest_research_and_solution_of_a_business_count(): void
    {
        $this->signInAsSuperAdministrator();
        $asha = $this->business();
        $asha->update(['business_type' => 'Dairy']);
        $old = $this->research($asha, score: 90);
        $this->opportunity($old, OpportunityCategory::Website);
        $this->price($this->solution($old), 500_000, 'Website');
        $new = $this->research($asha, version: 2, score: 70);
        $this->opportunity($new, OpportunityCategory::Crm);
        $this->opportunity($new, OpportunityCategory::Crm);
        $this->opportunity($new, OpportunityCategory::Ecommerce);
        $solution = $this->solution($new);
        $this->price($solution, 200_000);
        $this->price($solution, 250_000);

        $ravi = $this->business('Ravi Tools');
        $research = $this->research($ravi, score: 65);
        $this->opportunity($research, OpportunityCategory::Crm);
        $this->solution($research, SolutionStatus::NeedsPerson);
        $this->research($this->business('Failed'), DossierStatus::Failed, null);

        $now = app(OpportunityOverview::class)->now();

        $this->assertSame(['High priority' => 0, 'Strong' => 2, 'Potential' => 0, 'Research required' => 0, 'Low priority' => 0, 'Not suitable' => 0], $this->byLabel($now->scores));
        $this->assertSame(['CRM' => 2, 'E-commerce' => 1], $this->byLabel($now->types));
        $this->assertSame(['CRM / ERP' => 25_000_000], $this->byLabel($now->values));
        $this->assertSame(['No business type' => 2, 'Dairy' => 1], $this->byLabel($now->industries));
        $this->assertSame([70, 65], $now->best->pluck('score.total')->all());
        $this->get(self::PATH)->assertOk()
            ->assertSeeInOrder(['Best opportunities without a sent proposal', 'Asha Dairy', '70', 'Businesses by score', 'Businesses by kind of opportunity', 'Estimated value by solution', '₹2,50,000', 'Businesses by type'])
            ->assertSee(route('filament.admin.resources.research.view', ['business' => $asha->id]));
    }

    public function test_the_best_ones_are_qualified_active_and_not_sent_yet(): void
    {
        $this->research($this->business('Second'), score: 80);
        $this->research($this->business('First'), score: 95);
        $this->research($this->business('Not qualified'), score: 30);
        $this->research($this->business('Switched off', isActive: false), score: 99);
        $this->sentProposal($this->proposal($this->business('Sent'), [1 => 100])->id);
        $this->sentProposal($this->proposal($this->business('Sending failed'), [1 => 100])->id, []);
        $names = fn (): array => app(OpportunityOverview::class)->now()->best->pluck('business.business_name')->all();

        $this->signInWithMenus(Menu::Dashboard, Menu::Research, Menu::Proposals);
        $this->assertSame(['First', 'Second', 'Sending failed'], $names());

        // Without the menu nothing may tell that a proposal was sent.
        $this->signInWithMenus(Menu::Dashboard, Menu::Research);
        $this->assertSame(['First', 'Second', 'Sent', 'Sending failed'], $names());
        $this->get(self::PATH)->assertOk()->assertSee('Best opportunities')->assertDontSee('without a sent proposal');
    }

    public function test_without_data_it_says_so_and_without_a_menu_there_is_nothing(): void
    {
        $this->signInAsSuperAdministrator();
        $this->get(self::PATH)->assertOk()->assertSee(['There is none now.', 'No business has a score yet.', 'No opportunity was found yet.', 'No solution has a price yet.', 'There is no business yet.']);

        $this->signInWithMenus(Menu::Dashboard, Menu::Proposals);
        $this->get(self::PATH)->assertOk()->assertDontSee('Opportunities');
    }

    public function test_a_business_type_from_an_upload_is_escaped(): void
    {
        $this->signInAsSuperAdministrator();
        $this->business()->update(['business_type' => '<script>alert(1)</script>']);

        $this->get(self::PATH)->assertOk()->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    private function opportunity(ResearchDossier $dossier, OpportunityCategory $category): void
    {
        $dossier->opportunities()->create([
            'category' => $category, 'title' => 'Orders', 'description' => 'Orders', 'rationale' => 'Book', 'impact' => 'Time',
            'kind' => 'inference', 'confidence' => 'high', 'evidence_claim_ids' => [],
        ]);
    }

    /**
     * @param  list<Count>  $counts
     * @return array<string, int>
     */
    private function byLabel(array $counts): array
    {
        return array_column($counts, 'number', 'label');
    }
}
