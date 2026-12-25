<?php

namespace Tests\Feature\Leads;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Leads\Actions\CreateBusiness;
use Modules\Leads\Actions\DeleteBusiness;
use Modules\Leads\Actions\SetBusinessActive;
use Modules\Leads\Actions\UpdateBusiness;
use Modules\Leads\Contracts\BusinessUsage;
use Modules\Leads\Events\BusinessAdded;
use Modules\Leads\Exceptions\BusinessInUse;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportRow;
use Tests\TestCase;

class BusinessActionsTest extends TestCase
{
    use RefreshDatabase;

    private const array INPUT = [
        'business_name' => 'Ganesh Traders', 'mobile' => '+91 90000 00001', 'city_village' => 'Pune', 'website' => 'www.ganesh.in',
    ];

    public function test_a_business_is_created_clean_and_announced_once(): void
    {
        Event::fake([BusinessAdded::class]);

        $business = app(CreateBusiness::class)->handle([...self::INPUT, 'is_active' => false, 'id' => 999]);

        $this->assertTrue($business->is_active);
        $this->assertNotSame(999, $business->id);
        $this->assertDatabaseHas('businesses', ['id' => $business->id, 'mobile' => '9000000001', 'website_domain' => 'ganesh.in', 'is_active' => true]);
        Event::assertDispatchedTimes(BusinessAdded::class, 1);
    }

    public function test_the_event_waits_for_an_outer_transaction(): void
    {
        $sent = 0;
        Event::listen(BusinessAdded::class, function () use (&$sent): void {
            $sent++;
        });

        DB::beginTransaction();
        app(CreateBusiness::class)->handle(self::INPUT);
        $this->assertSame(0, $sent);
        DB::rollBack();
        $this->assertSame(0, $sent);

        DB::transaction(fn () => app(CreateBusiness::class)->handle(self::INPUT));
        $this->assertSame(1, $sent);
    }

    public function test_wrong_or_already_used_details_are_refused_on_their_own_field(): void
    {
        Business::factory()->create(['business_name' => 'Om Sai', 'mobile' => '9000000001', 'website' => 'https://ganesh.in']);

        $this->assertRefused(['mobile' => ['Enter the mobile number.']], fn () => app(CreateBusiness::class)->handle([...self::INPUT, 'mobile' => '']));
        $this->assertRefused([
            'mobile' => ['Same mobile number as "Om Sai".'],
            'website' => ['Same website as "Om Sai".'],
        ], fn () => app(CreateBusiness::class)->handle(self::INPUT));
        $this->assertDatabaseCount('businesses', 1);
    }

    public function test_an_update_refreshes_the_match_columns_and_sends_no_event(): void
    {
        $business = app(CreateBusiness::class)->handle(self::INPUT);
        Event::fake([BusinessAdded::class]);

        app(UpdateBusiness::class)->handle($business, [...self::INPUT, 'business_name' => 'Laxmi Hotel', 'city_village' => 'Satara', 'website' => null]);

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id, 'business_name' => 'Laxmi Hotel', 'mobile' => '9000000001', 'website' => null,
            'website_domain' => null, 'name_key' => 'laxmi hotel', 'name_block' => 'lax', 'city_key' => 'satara',
        ]);
        Event::assertNotDispatched(BusinessAdded::class);
    }

    public function test_an_update_cannot_take_the_mobile_of_another_business(): void
    {
        Business::factory()->create(['business_name' => 'Om Sai', 'mobile' => '9000000009']);
        $business = app(CreateBusiness::class)->handle(self::INPUT);

        $this->assertRefused(
            ['mobile' => ['Same mobile number as "Om Sai".']],
            fn () => app(UpdateBusiness::class)->handle($business, [...self::INPUT, 'mobile' => '9000000009']),
        );
        $this->assertSame('9000000001', $business->refresh()->mobile);
    }

    public function test_a_business_is_switched_off_and_on(): void
    {
        $business = Business::factory()->create();

        app(SetBusinessActive::class)->handle($business, false);
        $this->assertFalse($business->refresh()->is_active);

        app(SetBusinessActive::class)->handle($business, true);
        $this->assertTrue($business->refresh()->is_active);
    }

    public function test_a_free_business_is_deleted_and_its_upload_rows_stay(): void
    {
        $business = Business::factory()->create();
        $row = LeadImportRow::factory()->create(['matched_business_id' => $business->id]);

        app(DeleteBusiness::class)->handle($business);

        $this->assertModelMissing($business);
        $this->assertNull($row->refresh()->matched_business_id);
    }

    public function test_another_module_can_stop_a_delete(): void
    {
        $business = Business::factory()->create();
        $this->registerUsage($business->id, '2 proposals');
        $this->registerUsage($business->id, null);
        $this->registerUsage($business->id, 'research');

        try {
            app(DeleteBusiness::class)->handle($business);
            $this->fail('A business in use was deleted.');
        } catch (BusinessInUse $error) {
            $this->assertSame('This business is used in 2 proposals, research, so it cannot be deleted. Switch it off instead.', $error->getMessage());
        }

        $this->assertModelExists($business);
        app(DeleteBusiness::class)->handle(Business::factory()->create());
        $this->assertDatabaseCount('businesses', 1);
    }

    public function test_a_record_that_points_to_the_business_stops_a_delete_too(): void
    {
        Schema::create('test_proposals', function (Blueprint $table) {
            $table->foreignId('business_id')->constrained('businesses')->restrictOnDelete();
        });
        $business = Business::factory()->create();
        DB::table('test_proposals')->insert(['business_id' => $business->id]);

        try {
            app(DeleteBusiness::class)->handle($business);
            $this->fail('A business in use was deleted.');
        } catch (BusinessInUse $error) {
            $this->assertSame('This business is in use, so it cannot be deleted. Switch it off instead.', $error->getMessage());
        }

        $this->assertModelExists($business);
    }

    private function registerUsage(int $businessId, ?string $usedIn): void
    {
        $name = 'usage-'.count(iterator_to_array($this->app->tagged(BusinessUsage::class)));

        $this->app->bind($name, fn () => new class($businessId, $usedIn) implements BusinessUsage
        {
            public function __construct(private int $businessId, private ?string $usedIn) {}

            public function usedIn(int $businessId): ?string
            {
                return $businessId === $this->businessId ? $this->usedIn : null;
            }
        });
        $this->app->tag($name, BusinessUsage::class);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    private function assertRefused(array $errors, callable $action): void
    {
        try {
            $action();
            $this->fail('The values were accepted.');
        } catch (ValidationException $error) {
            $this->assertSame($errors, $error->errors());
        }
    }
}
