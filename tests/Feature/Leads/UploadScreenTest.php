<?php

namespace Tests\Feature\Leads;

use Filament\Actions\Testing\TestAction;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Audit\Models\AuditLog;
use Modules\Leads\Actions\StartUpload;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Filament\Resources\Businesses\Pages\ListBusinesses;
use Modules\Leads\Filament\Resources\Uploads\Pages\ListUploads;
use Modules\Leads\Jobs\ReadUploadedBusinesses;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Support\BusinessFields;
use Modules\Shared\Sheets\SheetFormat;
use Modules\Shared\Sheets\SheetReader;
use Modules\Shared\Sheets\SheetWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class UploadScreenTest extends LeadsScreenTestCase
{
    private function upload(string $content, string $name = 'leads.csv'): Testable
    {
        return Livewire::test(ListUploads::class)
            ->callAction('upload', ['file' => UploadedFile::fake()->createWithContent($name, $content)]);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function sheet(SheetFormat $format, array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test');
        app(SheetWriter::class)->write($format, $path, explode(',', self::CSV_HEADINGS), $rows);

        return (string) file_get_contents($path);
    }

    /**
     * @return array<string, array{SheetFormat}>
     */
    public static function formats(): array
    {
        return ['csv' => [SheetFormat::Csv], 'xlsx' => [SheetFormat::Xlsx], 'xls' => [SheetFormat::Xls]];
    }

    #[DataProvider('formats')]
    public function test_a_file_is_read_in_the_queue_and_then_deleted(SheetFormat $format): void
    {
        $user = $this->signInAsSuperAdministrator();
        Business::factory()->create(['business_name' => 'Om Sai', 'mobile' => '9000000009', 'city_village' => 'Pune']);

        $this->upload($this->sheet($format, [
            ['Asha', '9000000001', 'Pune', '', ''],
            ['Other', '9000000009', 'Goa', '', ''],
            ['Om Sai Traders', '9000000002', 'Pune', '', ''],
            ['Wrong', '123', 'Pune', '', ''],
        ]), 'leads.'.$format->value)->assertHasNoActionErrors()->assertNotified();

        $batch = LeadImportBatch::query()->sole();
        $this->assertSame(ImportStatus::Completed, $batch->status);
        $this->assertSame($user->id, $batch->uploaded_by);
        $this->assertSame([4, 1, 3], [$batch->total_count, $batch->added_count, $batch->rows()->count()]);
        $this->assertSame([1, 1], [$batch->duplicate_count, $batch->invalid_count]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_upload_is_one_line_in_the_audit_log(): void
    {
        $user = $this->signInAsSuperAdministrator();

        $this->upload(self::CSV_HEADINGS."\nAsha,9000000001,Pune,,\nTea,9000000002,Goa,,\nBad,1,Goa,,");

        $this->assertSame([], $this->audit('Business'));
        $entry = AuditLog::query()->where('action', 'imported')->sole();
        $this->assertSame([$user->id, 'Businesses'], [$entry->user_id, $entry->record_name]);
        $this->assertEquals([
            'file' => 'leads.csv', 'result' => 'Completed', 'rows' => 3, 'added' => 2, 'duplicate' => 0, 'to_review' => 0, 'wrong' => 1,
        ], $entry->new_values);
    }

    public function test_the_screen_only_queues_the_file(): void
    {
        $this->signInAsSuperAdministrator();
        Queue::fake();

        $this->upload(self::CSV_HEADINGS."\nAsha,9000000001,Pune,,");

        $this->assertSame(ImportStatus::Processing, LeadImportBatch::query()->sole()->status);
        $this->assertDatabaseCount('businesses', 0);
        Queue::assertPushed(fn (ReadUploadedBusinesses $job): bool => Storage::disk('local')->exists($job->path)
            && $job->timeout < config('queue.connections.database.retry_after'));
        Queue::assertPushedOn('uploads', ReadUploadedBusinesses::class);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_a_file_that_is_not_a_sheet_is_refused_under_the_field(): void
    {
        $this->signInAsSuperAdministrator();

        foreach (['leads.xlsx' => 'not a zip', 'leads.php' => '<?php', 'leads.csv' => "PK\x03\x04"] as $name => $content) {
            $this->upload($content, $name)->assertHasActionErrors(['file']);
        }

        Livewire::test(ListUploads::class)->callAction('upload', ['file' => null])->assertHasActionErrors(['file' => 'required']);
        $this->assertDatabaseCount('lead_import_batches', 0);
        $this->assertSame([], Storage::disk('local')->files('lead-uploads'));
    }

    public function test_a_sheet_that_cannot_be_used_fails_with_its_reason(): void
    {
        $this->signInAsSuperAdministrator();

        $this->upload("Name,Telephone\nAsha,9000000001");
        $this->upload(self::CSV_HEADINGS."\n");
        $this->upload($this->sheet(SheetFormat::Xlsx, array_fill(0, 3, ['A', '1', 'B', '', ''])), 'big.xlsx');

        [$columns, $empty] = LeadImportBatch::query()->orderBy('id')->get()->all();
        $this->assertSame(ImportStatus::Failed, $columns->status);
        $this->assertStringContainsString('The column "Mobile" is missing.', $columns->failure_reason);
        $this->assertSame('The file has no businesses below the headings.', $empty->failure_reason);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(3, AuditLog::query()->where('action', 'imported')->count());
        Livewire::test(ListUploads::class)->assertSee('The column "Mobile" is missing.');
    }

    public function test_the_row_limit_is_the_one_of_businesses(): void
    {
        config(['leads.max_upload_rows' => 2]);
        $this->signInAsSuperAdministrator();

        $this->upload(self::CSV_HEADINGS."\nA,9000000001,Pune,,\nB,9000000002,Goa,,\nC,9000000003,Agra,,");

        $this->assertSame('The file has more than 2 rows. Split it into smaller files.', LeadImportBatch::query()->sole()->failure_reason);
        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_a_job_that_died_closes_the_upload_and_deletes_the_file(): void
    {
        $this->signInAsSuperAdministrator();
        Queue::fake();
        $this->upload(self::CSV_HEADINGS."\nAsha,9000000001,Pune,,");
        $job = Queue::pushed(ReadUploadedBusinesses::class)->sole();
        $this->app['auth']->forgetGuards();

        $job->failed(new MaxAttemptsExceededException('SQLSTATE secret'));
        $job->failed(new RuntimeException('again'));

        $batch = LeadImportBatch::query()->sole();
        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertStringContainsString('technical error', $batch->failure_reason);
        $this->assertStringNotContainsString('SQLSTATE', $batch->failure_reason);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame($batch->uploaded_by, AuditLog::query()->where('action', 'imported')->sole()->user_id);
    }

    /** With the real database queue: the worker is gone, the job comes back after "retry_after" and is closed. */
    public function test_the_queue_hands_a_lost_job_back_and_fails_it(): void
    {
        config(['queue.default' => 'database']);
        $this->signInAsSuperAdministrator();
        $this->upload(self::CSV_HEADINGS."\nAsha,9000000001,Pune,,");
        DB::table('jobs')->update(['attempts' => 1, 'reserved_at' => now()->subSeconds(1900)->getTimestamp()]);

        $this->artisan('queue:work', ['--queue' => 'uploads,default', '--once' => true, '--sleep' => 0]);

        $this->assertSame(ImportStatus::Failed, LeadImportBatch::query()->sole()->status);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('businesses', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_finished_upload_is_never_marked_as_failed(): void
    {
        $batch = LeadImportBatch::factory()->create();

        (new ReadUploadedBusinesses($batch->id, 'lead-uploads/none.csv'))->failed(new LockTimeoutException);

        $this->assertSame(ImportStatus::Completed, $batch->refresh()->status);
    }

    public function test_when_the_queue_cannot_be_reached_nothing_stays_behind(): void
    {
        $user = $this->signInAsSuperAdministrator();
        Queue::shouldReceive('connection')->andThrow(new RuntimeException('Queue is down.'));
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, self::CSV_HEADINGS."\nAsha,9000000001,Pune,,");

        try {
            app(StartUpload::class)->handle($user, $path, 'leads.csv');
            $this->fail('The upload was started.');
        } catch (RuntimeException) {
            $this->assertSame(ImportStatus::Failed, LeadImportBatch::query()->sole()->status);
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_the_sample_file_has_the_13_headings_and_can_be_uploaded(): void
    {
        $this->signInAsSuperAdministrator();

        $page = Livewire::test(ListBusinesses::class)
            ->callAction([TestAction::make('upload'), TestAction::make('sample')])
            ->assertFileDownloaded('businesses-sample.xlsx');
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, base64_decode($page->effects['download']['content']));
        $headings = array_values(array_filter(app(SheetReader::class)->read($path, 'sample.xlsx')[1]));

        $this->assertCount(13, $headings);
        $this->assertSame(BusinessFields::headings(), $headings);
        $this->assertSame('Business name*', $headings[0]);
    }

    public function test_uploading_is_refused_once_the_menu_is_taken_away(): void
    {
        $user = $this->signInWithMenus(Menu::Businesses);
        $page = Livewire::test(ListUploads::class)->assertOk()->mountAction('upload');
        $user->role->update(['menus' => [Menu::Services->value]]);

        $page->call('callMountedAction')->assertForbidden();

        $this->assertDatabaseCount('lead_import_batches', 0);
    }

    public function test_five_thousand_rows_of_excel_fit_in_the_memory_of_a_worker(): void
    {
        $this->signInAsSuperAdministrator();
        $rows = array_map(fn (int $n): array => ["Shop {$n}", (string) (9000000000 + $n), "City {$n}", "a{$n}@shop{$n}.in", ''], range(1, 5000));
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, $this->sheet(SheetFormat::Xlsx, $rows));
        unset($rows);
        gc_collect_cycles();
        memory_reset_peak_usage();
        $before = memory_get_usage();

        app(StartUpload::class)->handle(auth()->user(), $path, 'large.xlsx');

        $megabytes = (memory_get_peak_usage() - $before) / 1024 / 1024;
        $this->assertSame(5000, LeadImportBatch::query()->sole()->added_count);
        $this->assertLessThan(80, $megabytes, "{$megabytes} MB");
    }
}
