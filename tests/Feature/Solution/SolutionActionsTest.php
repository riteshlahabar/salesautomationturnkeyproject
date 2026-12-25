<?php

namespace Tests\Feature\Solution;

use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Audit\Models\AuditLog;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Actions\MarkSolutionFailed;
use Modules\Solution\Actions\RequestSolution;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Events\SolutionReady;
use Modules\Solution\Filament\Resources\Solutions\Pages\ViewSolution;
use Modules\Solution\Jobs\BuildSolution;
use Modules\Solution\Models\Solution;

class SolutionActionsTest extends SolutionTestCase
{
    private function signInAsAdministrator(): User
    {
        $this->actingAs($user = User::factory()->superAdministrator()->create());

        return $user;
    }

    private function signInAsSeller(): User
    {
        $this->actingAs($user = User::factory()->withMenus(Menu::Solutions)->create());

        return $user;
    }

    private function failed(): Solution
    {
        $solution = Solution::create([
            'business_id' => $this->business->id,
            'dossier_id' => $this->dossier->id,
            'version' => 1,
            'status' => SolutionStatus::Designing,
        ]);
        app(MarkSolutionFailed::class)->handle($solution->id, new AiLimitReached('The monthly AI limit is reached.'));

        return $solution->refresh();
    }

    public function test_a_price_is_changed_with_a_reason(): void
    {
        $this->minimumPrice();
        $solution = $this->solve();
        $this->signInAsAdministrator();

        Livewire::test(ViewSolution::class, ['solution' => $solution->id])
            ->mountAction('change_price')
            ->assertMountedActionModalSee('The price now is ₹2,00,000')
            ->fillForm(['price' => '2,50,000', 'reason' => 'Extra training'])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('The price was changed.');

        $this->get("/admin/solutions/{$solution->id}")->assertSeeInOrder(['Price history', '₹2,00,000', '₹2,50,000', 'Extra training']);

        $this->assertSame(250_000_00, $solution->refresh()->currentPrice->price_paise);
        $this->assertSame(1, AuditLog::query()->where(['action' => 'price_changed', 'record_type' => 'Solution'])->count());
    }

    public function test_a_wrong_price_shows_under_its_own_field(): void
    {
        $this->minimumPrice();
        $solution = $this->solve();
        $this->signInAsAdministrator();
        $page = Livewire::test(ViewSolution::class, ['solution' => $solution->id])->mountAction('change_price');

        $page->callMountedAction()->assertHasFormErrors(['price' => 'required', 'reason' => 'required']);
        $page->fillForm(['price' => 'cheap', 'reason' => 'x'])->callMountedAction()->assertHasFormErrors(['price']);

        foreach (['1,99,999' => 'cannot be below the minimum price of ₹2,00,000', '250000.50' => 'whole rupees'] as $price => $message) {
            $page->fillForm(['price' => (string) $price, 'reason' => 'Discount'])
                ->callMountedAction()
                ->assertHasFormErrors(['price'])
                ->assertDispatched('form-validation-error');
            $this->assertStringContainsString($message, $page->errors()->first('mountedActions.0.data.price'));
        }

        $page->fillForm(['price' => '250000', 'reason' => '   '])->callMountedAction()->assertHasFormErrors(['reason']);
        $this->assertSame(1, $solution->calculations()->count());
    }

    public function test_a_person_chooses_a_minimum_price_when_the_solution_waits(): void
    {
        $solution = $this->solve();
        $this->assertSame(SolutionStatus::NeedsPerson, $solution->status);
        $minimum = $this->minimumPrice('Farm system', 300_000);
        $off = MinimumPrice::factory()->create(['solution' => 'Old', 'is_active' => false]);
        $this->signInAsAdministrator();

        Livewire::test(ViewSolution::class, ['solution' => $solution->id])
            ->assertSee('Needs person')
            ->assertActionHidden('change_price')
            ->mountAction('choose_minimum_price')
            ->assertMountedActionModalSee('costs money')
            ->assertFormFieldExists('minimum_price_id', fn (Select $field): bool => $field->getOptions() === [$minimum->id => 'Farm system, ₹3,00,000'])
            ->callMountedAction()
            ->assertHasFormErrors(['minimum_price_id' => 'required'])
            ->fillForm(['minimum_price_id' => $off->id])
            ->callMountedAction()
            ->assertHasFormErrors(['minimum_price_id'])
            ->fillForm(['minimum_price_id' => $minimum->id])
            ->callMountedAction()
            ->assertNotified('The solution has its price.')
            ->assertActionHidden('choose_minimum_price')
            ->assertSee('₹3,00,000');

        $this->assertSame(SolutionStatus::Ready, $solution->refresh()->status);
        Event::assertDispatched(SolutionReady::class);
        $this->assertSame(1, AuditLog::query()->where(['action' => 'updated', 'record_type' => 'Solution'])->count());
    }

    public function test_a_solution_without_a_main_module_does_not_ask_for_a_minimum_price(): void
    {
        $solution = $this->solve(['modules' => [$this->module(['needs' => []])]]);
        $this->signInAsAdministrator();

        Livewire::test(ViewSolution::class, ['solution' => $solution->id])
            ->assertSee('No module of the solution answers a need')
            ->assertSee('No module answers a proven need.')
            ->assertActionHidden('choose_minimum_price');
    }

    public function test_a_failed_solution_is_designed_again(): void
    {
        $solution = $this->failed();
        $user = $this->signInAsSeller();
        Queue::fake();

        Livewire::test(ViewSolution::class, ['solution' => $solution->id])
            ->assertSee('The monthly AI limit is reached.')
            ->mountAction('design_again')
            ->assertMountedActionModalSee('costs money')
            ->callMountedAction()
            ->assertNotified('The solution is in the queue.')
            ->assertActionHidden('design_again')
            ->assertSee('Designing');

        Queue::assertPushed(BuildSolution::class, 1);
        $entry = AuditLog::query()->where(['action' => 'updated', 'record_type' => 'Solution'])->sole();
        $this->assertSame(
            [$user->id, 'Solution for Asha Dairy (version 1)', ['status' => 'Failed'], ['status' => 'Designing']],
            [$entry->user_id, $entry->record_name, $entry->old_values, $entry->new_values],
        );
    }

    public function test_designing_again_is_refused_when_nobody_should_pay_for_it(): void
    {
        $solution = $this->failed();
        $seller = $this->signInAsSeller();
        $other = User::factory()->withMenus(Menu::Research)->create();
        Queue::fake();
        $request = app(RequestSolution::class);

        $this->assertRefused('not allowed', fn () => $request->handle($other, $solution->id));
        $request->handle($seller, $solution->id);
        $this->assertRefused('has not failed', fn () => $request->handle($seller, $solution->id));

        $solution->refresh()->update(['status' => SolutionStatus::Failed]);
        $this->newDossier(version: 2);
        $this->assertRefused('newer research', fn () => $request->handle($seller, $solution->id));

        Queue::assertPushed(BuildSolution::class, 1);
        $this->assertSame(1, Solution::count());
    }

    public function test_a_normal_role_cannot_reach_the_price_actions(): void
    {
        $waiting = $this->solve();
        $this->minimumPrice('Farm system', 300_000);
        $this->signInAsSeller();

        foreach (['change_price', 'choose_minimum_price'] as $action) {
            Livewire::test(ViewSolution::class, ['solution' => $waiting->id])
                ->assertActionHidden($action)
                ->call('mountAction', $action)
                ->assertDontSee('Farm system')
                ->call('callMountedAction');
        }

        $this->assertSame(SolutionStatus::NeedsPerson, $waiting->refresh()->status);
        $this->assertNull($waiting->chosen_minimum_price_id);
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('It was not refused.');
        } catch (ActionRefused $refused) {
            $this->assertStringContainsString($message, $refused->getMessage());
        }
    }
}
