<?php

namespace Tests\Feature\Audit;

use Illuminate\Support\Carbon;
use Livewire\Livewire;
use LogicException;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use Modules\Audit\Models\AuditLog;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\EditMinimumPrice;
use Modules\Catalogue\Filament\Resources\Services\Pages\ListServices;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;
use Tests\PanelTestCase;

class AuditLogTest extends PanelTestCase
{
    public function test_a_price_change_keeps_the_old_and_the_new_price(): void
    {
        $user = $this->signInAsSuperAdministrator();
        $price = MinimumPrice::factory()->create(['minimum_price_paise' => 5_000_000]);

        Livewire::test(EditMinimumPrice::class, ['record' => $price->id])
            ->fillForm(['minimum_price' => '1,50,000'])
            ->call('save')
            ->assertHasNoFormErrors();

        $entry = AuditLog::query()->where('action', AuditAction::PriceChanged)->sole();
        $this->assertSame(['minimum_price_paise' => 5_000_000], $entry->old_values);
        $this->assertSame(['minimum_price_paise' => 15_000_000], $entry->new_values);
        $this->assertSame($user->id, $entry->user_id);
        $this->assertSame('127.0.0.1', $entry->ip_address);
        $this->assertSame($price->solution, $entry->record_name);
    }

    public function test_an_import_is_recorded(): void
    {
        $this->signInAsSuperAdministrator();

        $this->importCsv(ListServices::class, "Name\nSEO\nHosting\n", 'services.csv');

        $entry = AuditLog::query()->where('action', AuditAction::Imported)->sole();
        $this->assertSame('Services', $entry->record_name);
        $this->assertSame(['file' => 'services.csv', 'added' => 2, 'updated' => 0, 'unchanged' => 0], $entry->new_values);
        $this->assertSame(2, AuditLog::query()->where('action', AuditAction::Created)->where('record_type', 'Service')->count());
    }

    public function test_the_log_can_only_be_added_to(): void
    {
        Service::factory()->create();
        $entry = AuditLog::query()->firstOrFail();

        $attempts = [
            fn () => $entry->update(['user_name' => 'x']),
            fn () => $entry->delete(),
            fn () => AuditLog::query()->delete(),
            fn () => AuditLog::query()->update(['user_name' => 'x']),
        ];

        foreach ($attempts as $attempt) {
            try {
                $attempt();
                $this->fail('The audit log was changed.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertModelExists($entry);
    }

    public function test_the_screen_shows_indian_time_and_readable_values(): void
    {
        Carbon::setTestNow('2026-12-25 18:35:00');
        $this->signInAsSuperAdministrator();
        MinimumPrice::factory()->create(['minimum_price_paise' => 15_000_000]);

        Livewire::test(ListAuditLogs::class)
            ->assertSee('26/12/2026 12:05 AM')
            ->assertSee('Minimum price: ₹1,50,000')
            ->assertActionDoesNotExist('import')
            ->assertActionDoesNotExist('create')
            ->assertActionExists('export_csv');
    }
}
