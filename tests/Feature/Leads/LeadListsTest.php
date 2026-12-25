<?php

namespace Tests\Feature\Leads;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Leads\Data\BusinessFilter;
use Modules\Leads\Data\ListOptions;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;
use Modules\Leads\Repositories\BusinessRepository;
use Modules\Leads\Repositories\LeadImportRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LeadListsTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('filters')]
    public function test_businesses_are_filtered(BusinessFilter $filter, array $expected): void
    {
        Business::factory()->create(['business_name' => 'Ganesh 100% Traders', 'mobile' => '9000000001', 'city_village' => 'Pune', 'business_type' => 'Grocery', 'state' => 'Maharashtra']);
        Business::factory()->inactive()->create(['business_name' => 'Laxmi Hotel', 'mobile' => '9000000002', 'city_village' => 'Pune', 'email' => 'a@laxmi.in', 'state' => 'Goa']);
        Business::factory()->create(['business_name' => 'Om Sai', 'mobile' => '9000000003', 'city_village' => 'Nashik', 'contact_person' => 'Ganesh Patil']);

        $page = app(BusinessRepository::class)->paginate($filter, new ListOptions('business_name'));

        $this->assertSame($expected, $page->pluck('business_name')->all());
    }

    public static function filters(): array
    {
        return [
            'none' => [new BusinessFilter, ['Ganesh 100% Traders', 'Laxmi Hotel', 'Om Sai']],
            'search in any detail' => [new BusinessFilter(search: ' ganesh '), ['Ganesh 100% Traders', 'Om Sai']],
            'search by mobile' => [new BusinessFilter(search: '0002'), ['Laxmi Hotel']],
            'percent sign is only text' => [new BusinessFilter(search: '%'), ['Ganesh 100% Traders']],
            'quote is only text' => [new BusinessFilter(search: "' or 1=1 --"), []],
            'city' => [new BusinessFilter(city: 'pune'), ['Ganesh 100% Traders', 'Laxmi Hotel']],
            'type' => [new BusinessFilter(businessType: 'Grocery'), ['Ganesh 100% Traders']],
            'state' => [new BusinessFilter(state: 'goa'), ['Laxmi Hotel']],
            'off' => [new BusinessFilter(isActive: false), ['Laxmi Hotel']],
            'together' => [new BusinessFilter(city: 'Pune', isActive: true), ['Ganesh 100% Traders']],
        ];
    }

    public function test_businesses_are_sorted_and_paged(): void
    {
        foreach (['B', 'C', 'A'] as $day => $name) {
            Business::factory()->create(['business_name' => $name, 'created_at' => now()->addDays($day)]);
        }

        $list = fn (ListOptions $options): array => app(BusinessRepository::class)->paginate(options: $options)->pluck('business_name')->all();

        $this->assertSame(['A', 'C', 'B'], $list(new ListOptions));
        $this->assertSame(['C', 'B'], $list(new ListOptions('business_name', descending: true, perPage: 2)));
        $this->assertSame(['A'], $list(new ListOptions('business_name', descending: true, perPage: 2, page: 2)));
        $this->assertSame(['A', 'C', 'B'], $list(new ListOptions('id; drop table businesses')));
        $this->assertSame(100, (new ListOptions(perPage: 5000))->perPage);
        $this->assertSame(1, (new ListOptions(perPage: 0))->perPage);
    }

    public function test_uploads_and_their_rows_are_listed(): void
    {
        $first = LeadImportBatch::factory()->create(['file_name' => 'Pune.xlsx']);
        $second = LeadImportBatch::factory()->create(['file_name' => 'Nashik.xlsx', 'status' => ImportStatus::Failed, 'created_at' => now()->addDay()]);
        $business = Business::factory()->create();
        LeadImportRow::factory()->for($first, 'batch')->create(['row_number' => 9, 'matched_business_id' => $business->id]);
        LeadImportRow::factory()->for($first, 'batch')->create(['row_number' => 3, 'status' => ImportRowStatus::Invalid]);
        LeadImportRow::factory()->for($second, 'batch')->create(['row_number' => 5]);

        $imports = app(LeadImportRepository::class);

        $this->assertSame([$second->id, $first->id], $imports->batches()->pluck('id')->all());
        $this->assertSame([$first->id], $imports->batches('pune')->pluck('id')->all());
        $this->assertSame([$second->id], $imports->batches(status: ImportStatus::Failed)->pluck('id')->all());
        $this->assertSame([3, 9], $imports->rows($first->id)->pluck('row_number')->all());
        $this->assertSame([5, 9], $imports->rows(status: ImportRowStatus::Review, options: new ListOptions('row_number'))->pluck('row_number')->all());

        $row = $imports->rows($first->id, ImportRowStatus::Review)->first();
        $this->assertTrue($row->relationLoaded('matchedBusiness'));
        $this->assertTrue($row->matchedBusiness->is($business));
    }
}
