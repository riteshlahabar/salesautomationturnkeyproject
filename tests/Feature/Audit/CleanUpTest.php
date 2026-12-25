<?php

namespace Tests\Feature\Audit;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Ai\Models\AiUsage;
use Modules\Audit\Contracts\TechnicalRecords;
use Modules\Audit\Models\AuditLog;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Support\UploadStore;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\PanelTestCase;

/** GOV-019. */
class CleanUpTest extends PanelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['retention.days' => ['sign_ins' => null, 'ai_runs' => null, 'upload_files' => null]]);
    }

    public function test_the_settings_are_empty_until_the_user_fills_them(): void
    {
        $config = require base_path('modules/Audit/config/retention.php');
        $example = file_get_contents(base_path('.env.example'));

        $this->assertSame(['sign_ins', 'ai_runs', 'upload_files'], array_keys($config['days']));
        $this->assertSame([], array_filter($config['days']));
        foreach (['RETENTION_SIGN_IN_DAYS', 'RETENTION_AI_RUN_DAYS', 'RETENTION_UPLOAD_FILE_DAYS'] as $name) {
            $this->assertMatchesRegularExpression("/^{$name}=\r?$/m", $example);
        }
    }

    public function test_nothing_is_deleted_without_a_period(): void
    {
        config(['retention.days.ai_runs' => '']);
        $this->oldRecords();
        $before = $this->counts();

        $this->artisan('audit:clean-up')->expectsOutputToContain('everything is kept')->assertSuccessful();

        $this->assertSame($before, $this->counts());
    }

    public function test_old_technical_records_go_and_business_history_stays(): void
    {
        config(['retention.days' => ['sign_ins' => '30', 'ai_runs' => '30', 'upload_files' => '30'], 'retention.batch_size' => 2]);
        $this->oldRecords();

        $this->artisan('audit:clean-up')->assertSuccessful();

        // Left: the newest sign-in, the price, the change of it, and the entry of this clean-up.
        $this->assertSame(['login', 'created', 'price_changed', 'cleaned_up'], AuditLog::query()->orderBy('id')->get()->map(fn (AuditLog $entry): string => $entry->action->value)->all());
        $this->assertSame(['succeeded', 'failed'], AiUsage::query()->orderBy('id')->get()->map(fn (AiUsage $run): string => $run->status->value)->all());
        $this->assertSame(['lead-uploads/new.csv'], UploadStore::disk()->files(UploadStore::FOLDER));
        $entry = AuditLog::query()->where('action', 'cleaned_up')->sole();
        $this->assertEquals(['sign_ins' => 5, 'ai_runs' => 3, 'upload_files' => 1], $entry->new_values);
        $this->assertNull($entry->user_id);

        $this->artisan('audit:clean-up')->assertSuccessful();
        $this->assertSame(1, AuditLog::query()->where('action', 'cleaned_up')->count());
    }

    public function test_a_dry_run_only_counts(): void
    {
        config(['retention.days' => ['sign_ins' => 30, 'ai_runs' => 30, 'upload_files' => null]]);
        $this->oldRecords();
        $before = $this->counts();

        $this->artisan('audit:clean-up --dry-run')
            ->expectsOutputToContain('sign ins: 5 would be deleted')
            ->expectsOutputToContain('ai runs: 3 would be deleted')
            ->doesntExpectOutputToContain('upload files')
            ->assertSuccessful();

        $this->assertSame($before, $this->counts());
    }

    #[DataProvider('wrongPeriods')]
    public function test_a_wrong_period_deletes_nothing_at_all(mixed $period): void
    {
        config(['retention.days' => ['sign_ins' => 30, 'ai_runs' => $period, 'upload_files' => null]]);
        $this->oldRecords();
        $before = $this->counts();

        $this->artisan('audit:clean-up')->expectsOutputToContain('"ai_runs"')->assertFailed();

        $this->assertSame($before, $this->counts());
    }

    /** @return array<string, array{mixed}> */
    public static function wrongPeriods(): array
    {
        return ['zero' => ['0'], 'negative' => ['-5'], 'words' => ['30 days'], 'yes' => [true], 'half' => ['1.5'], 'too long' => ['999999']];
    }

    public function test_no_file_is_deleted_while_an_upload_still_waits(): void
    {
        config(['retention.days.upload_files' => 30]);
        $this->uploadFile('old.csv', 31);
        LeadImportBatch::factory()->create(['status' => ImportStatus::Processing]);

        $this->artisan('audit:clean-up')->assertSuccessful();

        UploadStore::disk()->assertExists('lead-uploads/old.csv');
    }

    public function test_what_is_gone_is_in_the_log_also_after_an_error(): void
    {
        config(['retention.days' => ['sign_ins' => 30, 'broken' => 30]]);
        $this->oldRecords();
        $broken = $this->createStub(TechnicalRecords::class);
        $broken->method('name')->willReturn('broken');
        $broken->method('deleteBefore')->willThrowException(new RuntimeException('Disk error'));
        $this->app->instance('broken-records', $broken);
        $this->app->tag(['broken-records'], TechnicalRecords::class);

        $this->assertThrows(fn () => $this->artisan('audit:clean-up')->run(), RuntimeException::class, 'Disk error');

        $this->assertEquals(['sign_ins' => 5, 'broken' => 0], AuditLog::query()->where('action', 'cleaned_up')->sole()->new_values);
    }

    public function test_it_runs_every_night_in_indian_time(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())->sole(fn (Event $event): bool => str_contains((string) $event->command, 'audit:clean-up'));

        $this->assertSame(['30 2 * * *', 'Asia/Kolkata', true], [$event->expression, $event->timezone, $event->withoutOverlapping]);
    }

    /** Five old sign-ins, three old AI runs without an answer and one old file; the rest must stay. */
    private function oldRecords(): void
    {
        foreach (['login', 'logout', 'failed_login', 'login', 'login'] as $action) {
            $this->auditEntry($action, 31);
        }

        $this->auditEntry('login', 29);
        MinimumPrice::factory()->create()->update(['minimum_price_paise' => 900_000_00]);
        DB::table('audit_logs')->whereIn('action', ['created', 'price_changed'])->update(['created_at' => now()->subYears(3)]);

        foreach (['failed', 'refused', 'unknown', 'succeeded'] as $status) {
            $this->aiRun($status, 31);
        }

        $this->aiRun('failed', 29);
        $this->uploadFile('old.csv', 31);
        $this->uploadFile('new.csv', 29);
    }

    private function auditEntry(string $action, int $daysOld): void
    {
        DB::table('audit_logs')->insert(['action' => $action, 'created_at' => now()->subDays($daysOld)]);
    }

    private function aiRun(string $status, int $daysOld): void
    {
        DB::table('ai_usages')->insert([
            'month' => '2026-12', 'task' => 'score', 'provider' => 'anthropic', 'model' => 'claude-haiku-5-5', 'prompt_version' => 'v1',
            'status' => $status, 'cost_nano_usd' => 0, 'created_at' => now()->subDays($daysOld), 'updated_at' => now()->subDays($daysOld),
        ]);
    }

    private function uploadFile(string $name, int $daysOld): void
    {
        $path = UploadStore::FOLDER.'/'.$name;
        UploadStore::disk()->put($path, 'Business name');
        touch(UploadStore::disk()->path($path), now()->subDays($daysOld)->getTimestamp());
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        return [
            'audit' => AuditLog::query()->count(),
            'runs' => AiUsage::query()->count(),
            'files' => count(UploadStore::disk()->files(UploadStore::FOLDER)),
        ];
    }
}
