<?php

namespace Tests\Feature\Leads;

use Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Leads\Actions\ImportBusinesses;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Events\BusinessAdded;
use Modules\Leads\Exceptions\UnusableSheet;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ImportBusinessesTest extends TestCase
{
    use BuildsSheets, RefreshDatabase;

    public function test_new_businesses_are_added_with_all_thirteen_fields(): void
    {
        $user = config('auth.providers.users.model')::factory()->create();

        $batch = app(ImportBusinesses::class)->handle([
            ['Business name*', 'Contact person', 'Mobile*', 'Email', 'Website', 'Business type', 'Address', 'Area/Locality', 'City/Village*', 'Landmark', 'District', 'State', 'Pincode'],
            ['Ganesh Traders', 'A. Patil', 919876543210.0, 'Info@Ganesh.in', 'www.ganesh.in', 'Grocery', '12 MG Road', 'Camp', 'Pune', 'Near temple', 'Pune', 'Maharashtra', 411001],
        ], 'C:/uploads/leads.xlsx', $user->id);

        $this->assertSame([1, 0, 0, 0], $this->counts($batch));
        $this->assertSame(ImportStatus::Completed, $batch->status);
        $this->assertSame('leads.xlsx', $batch->file_name);
        $this->assertSame($user->id, $batch->uploaded_by);
        $this->assertDatabaseHas('businesses', [
            'business_name' => 'Ganesh Traders', 'contact_person' => 'A. Patil', 'mobile' => '9876543210',
            'email' => 'info@ganesh.in', 'website' => 'https://www.ganesh.in', 'business_type' => 'Grocery',
            'address' => '12 MG Road', 'area_locality' => 'Camp', 'city_village' => 'Pune', 'landmark' => 'Near temple',
            'district' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001', 'is_active' => true,
            'website_domain' => 'ganesh.in', 'name_key' => 'ganesh traders', 'name_block' => 'gan', 'city_key' => 'pune',
        ]);
        $this->assertNotNull(Business::query()->sole()->created_at);
        $this->assertDatabaseCount('lead_import_rows', 0);
    }

    #[DataProvider('sameBusiness')]
    public function test_a_stored_business_with_the_same_detail_is_a_duplicate(array $row, string $field, string $message): void
    {
        $stored = Business::factory()->inactive()->create([
            'business_name' => 'Ganesh Traders', 'mobile' => '9876543210', 'email' => 'a@ganesh.in', 'website' => 'https://ganesh.in',
        ]);

        $batch = $this->import([$row]);

        $this->assertSame([0, 1, 0, 0], $this->counts($batch));
        $kept = $batch->rows()->sole();
        $this->assertSame(ImportRowStatus::Duplicate, $kept->status);
        $this->assertSame(2, $kept->row_number);
        $this->assertSame([$field => $message], $kept->reasons);
        $this->assertSame('Om Sai', $kept->data['business_name']);
        $this->assertTrue($kept->matchedBusiness->is($stored));
        $this->assertDatabaseCount('businesses', 1);
    }

    public static function sameBusiness(): array
    {
        return [
            [['Om Sai', '+91 98765-43210', 'Nashik'], 'mobile', 'Same mobile number as "Ganesh Traders".'],
            [['Om Sai', '9000000001', 'Nashik', 'A@GANESH.IN'], 'email', 'Same email as "Ganesh Traders".'],
            [['Om Sai', '9000000001', 'Nashik', null, 'http://www.ganesh.in/contact'], 'website', 'Same website as "Ganesh Traders".'],
        ];
    }

    public function test_a_shared_host_does_not_make_two_businesses_the_same(): void
    {
        $batch = $this->import([
            ['Ganesh Traders', '9000000001', 'Pune', null, 'facebook.com/ganesh'],
            ['Om Sai Motors', '9000000002', 'Pune', null, 'https://www.facebook.com/omsai'],
            ['Laxmi Hotel', '9000000003', 'Pune', null, 'https://www.justdial.com/laxmi'],
            ['Royal Gym', '9000000004', 'Pune', null, 'https://www.justdial.com/royal'],
        ]);

        $this->assertSame([4, 0, 0, 0], $this->counts($batch));
        $this->assertSame(4, Business::query()->whereNull('website_domain')->count());
    }

    public function test_a_similar_name_in_the_same_city_waits_for_review(): void
    {
        $stored = Business::factory()->create(['business_name' => 'Ganesh Traders Pvt Ltd', 'city_village' => 'Pune']);

        $batch = $this->import([
            ['Ganesh Traders', '9000000001', ' PUNE '],
            ['Ganesh Traders', '9000000002', 'Nashik'],
        ]);

        $this->assertSame([1, 0, 1, 0], $this->counts($batch));
        $row = $batch->rows()->sole();
        $this->assertSame(ImportRowStatus::Review, $row->status);
        $this->assertSame(['business_name' => 'Similar name in the same city as "Ganesh Traders Pvt Ltd".'], $row->reasons);
        $this->assertTrue($row->matchedBusiness->is($stored));
        $this->assertDatabaseMissing('businesses', ['mobile' => '9000000001']);
    }

    public function test_duplicates_inside_the_file_are_found(): void
    {
        $batch = $this->import([
            ['Ganesh Traders', '9000000001', 'Pune'],
            ['Om Sai Motors', '09000000001', 'Nashik'],
            ['Ganesh Trader', '9000000002', 'Pune'],
            ['Laxmi Hotel', '9000000002', 'Satara'],
        ]);

        $this->assertSame([1, 2, 1, 0], $this->counts($batch));
        $added = Business::query()->sole();
        $rows = $batch->rows()->orderBy('row_number')->get();

        $this->assertSame([3, 4, 5], $rows->pluck('row_number')->all());
        $this->assertSame(['mobile' => 'Same mobile number as "Ganesh Traders" (row 2 of this file).'], $rows[0]->reasons);
        $this->assertSame($added->id, $rows[0]->matched_business_id);
        $this->assertSame(ImportRowStatus::Review, $rows[1]->status);
        $this->assertSame($added->id, $rows[1]->matched_business_id);
        $this->assertSame(['mobile' => 'Same mobile number as "Ganesh Trader" (row 4 of this file).'], $rows[2]->reasons);
        $this->assertNull($rows[2]->matched_business_id);
    }

    public function test_wrong_rows_are_kept_with_a_message_for_each_field(): void
    {
        $batch = $this->import([
            [null, '123', 'Pune'],
            ['Ganesh Traders', '9000000001', 'Pune'],
        ]);

        $this->assertSame([1, 0, 0, 1], $this->counts($batch));
        $row = $batch->rows()->sole();
        $this->assertSame(ImportRowStatus::Invalid, $row->status);
        $this->assertEqualsCanonicalizing(['business_name', 'mobile'], array_keys($row->reasons));
        $this->assertSame('123', $row->data['mobile']);
    }

    public function test_blank_rows_are_skipped_but_row_numbers_stay_right(): void
    {
        $batch = app(ImportBusinesses::class)->handle([
            [null, null],
            self::HEADINGS,
            ['', '  '],
            ['Ganesh Traders', '1', 'Pune'],
        ], 'a.csv');

        $this->assertSame([0, 0, 0, 1], $this->counts($batch));
        $this->assertSame(4, $batch->rows()->sole()->row_number);
    }

    public function test_a_reader_can_give_its_own_row_numbers(): void
    {
        $rows = (function (): Generator {
            yield 1 => self::HEADINGS;
            yield 5 => ['Ganesh Traders', '1', 'Pune'];
            yield 9 => ['Om Sai', '2', 'Pune'];
        })();

        $batch = app(ImportBusinesses::class)->handle($rows, 'a.csv');

        $this->assertSame([5, 9], $batch->rows()->orderBy('row_number')->pluck('row_number')->all());
    }

    #[DataProvider('uselessFiles')]
    public function test_a_file_that_cannot_be_used_saves_nothing(array $rows, string $message): void
    {
        try {
            app(ImportBusinesses::class)->handle($rows, 'a.xlsx');
            $this->fail('The file was accepted.');
        } catch (UnusableSheet $error) {
            $this->assertSame($message, $error->getMessage());
        }

        $this->assertDatabaseCount('lead_import_batches', 0);
    }

    public static function uselessFiles(): array
    {
        return [
            [[], 'The file is empty.'],
            [[[null, ' ']], 'The file is empty.'],
            [[self::HEADINGS], 'The file has no businesses below the headings.'],
            [[['Business name', 'City'], ['Ganesh', 'Pune']], 'The column "Mobile" is missing.'],
        ];
    }

    public function test_the_same_file_again_adds_nothing(): void
    {
        $rows = [['Ganesh Traders', '9000000001', 'Pune'], ['Om Sai Motors', '9000000002', 'Pune']];

        $this->assertSame([2, 0, 0, 0], $this->counts($this->import($rows)));
        $this->assertSame([0, 2, 0, 0], $this->counts($this->import($rows)));
        $this->assertDatabaseCount('businesses', 2);
    }

    public function test_the_event_is_sent_once_for_each_new_business_only(): void
    {
        Event::fake([BusinessAdded::class]);

        $this->import([
            ['Ganesh Traders', '9000000001', 'Pune'],
            ['Ganesh Trader', '9000000002', 'Pune'],
            ['Ganesh Traders', '9000000001', 'Pune'],
            ['Om Sai Motors', '9000000003', 'Pune'],
            ['Wrong', '1', 'Pune'],
        ]);

        $sent = Event::dispatched(BusinessAdded::class)->map(fn (array $arguments): int => $arguments[0]->businessId);
        $this->assertEqualsCanonicalizing(Business::query()->pluck('id')->all(), $sent->all());
        $this->assertCount(2, $sent);
    }

    public function test_a_failing_listener_does_not_stop_the_upload(): void
    {
        $calls = 0;
        Event::listen(BusinessAdded::class, function () use (&$calls): void {
            $calls++;

            throw new RuntimeException('Research is down');
        });

        $batch = $this->import([['Ganesh Traders', '9000000001', 'Pune'], ['Om Sai Motors', '9000000002', 'Pune']]);

        $this->assertSame(2, $calls);
        $this->assertSame(ImportStatus::Completed, $batch->status);
    }

    public function test_when_the_reader_breaks_the_upload_is_marked_failed_and_saved_parts_stay(): void
    {
        Event::fake([BusinessAdded::class]);

        $rows = (function (): Generator {
            yield self::HEADINGS;

            foreach (range(1, 600) as $number) {
                yield ["Business {$number}", (string) (9000000000 + $number), "City {$number}"];
            }

            throw new RuntimeException('Broken file');
        })();

        try {
            app(ImportBusinesses::class)->handle($rows, 'a.xlsx');
            $this->fail('The error was hidden.');
        } catch (RuntimeException $error) {
            $this->assertSame('Broken file', $error->getMessage());
        }

        $batch = LeadImportBatch::query()->sole();
        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame([500, 0, 0, 0], $this->counts($batch));
        $this->assertDatabaseCount('businesses', 500);
        Event::assertDispatchedTimes(BusinessAdded::class, 500);
    }

    public function test_text_that_looks_like_sql_is_only_text(): void
    {
        $name = "Robert'); DROP TABLE businesses;--";

        $this->import([[$name, '9000000001', "Pune' OR 1=1"], ['x"\\', '1', '{"a":1}']]);

        $this->assertSame($name, Business::query()->sole()->business_name);
        $this->assertSame('x"\\', LeadImportRow::query()->sole()->data['business_name']);
    }
}
