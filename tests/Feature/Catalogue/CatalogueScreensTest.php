<?php

namespace Tests\Feature\Catalogue;

use Livewire\Livewire;
use Modules\Catalogue\Enums\Readiness;
use Modules\Catalogue\Filament\Resources\Components\Pages\CreateComponent;
use Modules\Catalogue\Filament\Resources\Components\Pages\ListComponents;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\CreateMinimumPrice;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\EditMinimumPrice;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\ListMinimumPrices;
use Modules\Catalogue\Filament\Resources\Services\Pages\CreateService;
use Modules\Catalogue\Filament\Resources\Services\Pages\EditService;
use Modules\Catalogue\Filament\Resources\Services\Pages\ListServices;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;
use Tests\PanelTestCase;

class CatalogueScreensTest extends PanelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->signInAsSuperAdministrator();
    }

    public function test_a_service_is_created_and_edited(): void
    {
        Livewire::test(CreateService::class)
            ->call('create')
            ->assertHasFormErrors(['name' => 'required'])
            ->fillForm(['name' => 'SEO', 'description' => 'Search ranking'])
            ->call('create')
            ->assertHasNoFormErrors();

        $service = Service::query()->sole();
        Livewire::test(EditService::class, ['record' => $service->id])
            ->fillForm(['name' => 'SEO and ads'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('SEO and ads', $service->refresh()->name);
    }

    public function test_a_name_is_unique_in_any_letter_case(): void
    {
        Service::factory()->create(['name' => 'SEO']);

        Livewire::test(CreateService::class)
            ->fillForm(['name' => 'seo'])
            ->call('create')
            ->assertHasFormErrors(['name']);
    }

    public function test_a_component_needs_a_known_readiness(): void
    {
        Livewire::test(CreateComponent::class)
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'readiness' => 'required'])
            ->fillForm(['name' => 'Login', 'readiness' => 'made_up'])
            ->call('create')
            ->assertHasFormErrors(['readiness'])
            ->fillForm(['name' => 'Login', 'readiness' => Readiness::PrototypeOnly->value])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(Readiness::PrototypeOnly, Component::query()->sole()->readiness);
    }

    public function test_a_price_is_typed_in_rupees_and_stored_in_paise(): void
    {
        Livewire::test(CreateMinimumPrice::class)
            ->fillForm(['solution' => 'CRM', 'minimum_price' => 'free'])
            ->call('create')
            ->assertHasFormErrors(['minimum_price'])
            ->fillForm(['minimum_price' => '0'])
            ->call('create')
            ->assertHasFormErrors(['minimum_price'])
            ->fillForm(['minimum_price' => '1,50,000'])
            ->call('create')
            ->assertHasNoFormErrors();

        $price = MinimumPrice::query()->sole();
        $this->assertSame(15_000_000, $price->minimum_price_paise);
        Livewire::test(EditMinimumPrice::class, ['record' => $price->id])->assertFormSet(['minimum_price' => '1,50,000']);
        Livewire::test(ListMinimumPrices::class)->assertSee('₹1,50,000');
    }

    public function test_every_list_can_switch_and_delete(): void
    {
        $lists = [
            [ListServices::class, Service::factory()->create()],
            [ListComponents::class, Component::factory()->create()],
            [ListMinimumPrices::class, MinimumPrice::factory()->create()],
        ];

        foreach ($lists as [$page, $record]) {
            $this->switchActive($page, $record, false);
            $this->assertFalse($record->refresh()->is_active);
            $this->switchActive($page, $record, true);
            $this->assertTrue($record->refresh()->is_active);
            $this->deleteFromList($page, $record);
            $this->assertModelMissing($record);
        }
    }

    public function test_the_list_is_paged_searched_and_sorted_by_the_server(): void
    {
        $services = Service::factory()->count(30)->sequence(fn ($sequence): array => ['name' => sprintf('Service %02d', $sequence->index)])->create();

        Livewire::test(ListServices::class)
            ->assertCountTableRecords(30)
            ->assertCanSeeTableRecords($services->take(25), inOrder: true)
            ->assertCanNotSeeTableRecords($services->skip(25))
            ->sortTable('name', 'desc')
            ->assertCanSeeTableRecords($services->reverse()->take(25), inOrder: true)
            ->searchTable('Service 07')
            ->assertCountTableRecords(1);
    }
}
