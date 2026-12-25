<?php

namespace Tests\Feature\Shared;

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Access\Filament\Resources\Users\Pages\ListUsers;
use Modules\Audit\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use Modules\Catalogue\Filament\Resources\Components\Pages\ListComponents;
use Modules\Catalogue\Filament\Resources\Services\Pages\ListServices;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\Service;
use Modules\Shared\Sheets\SheetFormat;
use Modules\Shared\Sheets\SheetReader;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PanelTestCase;

class SheetExportTest extends PanelTestCase
{
    #[DataProvider('formats')]
    public function test_an_export_can_be_imported_again(string $extension): void
    {
        $this->signInAsSuperAdministrator();
        $component = Component::factory()->create([
            'name' => '=1+1',
            'capabilities' => "Line one\nLine two, with \"quotes\" and ₹",
            'limitations' => null,
        ]);

        $file = $this->export(ListComponents::class, $extension);
        $component->update(['name' => '=1+1', 'capabilities' => 'Changed']);

        Livewire::test(ListComponents::class)
            ->callAction('import', ['file' => UploadedFile::fake()->createWithContent("components.{$extension}", $file)])
            ->assertNotified('Import finished');

        $this->assertDatabaseCount('components', 1);
        $this->assertSame("Line one\nLine two, with \"quotes\" and ₹", $component->refresh()->capabilities);
        $this->assertSame('=1+1', $component->name);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function formats(): array
    {
        return ['csv' => ['csv'], 'xlsx' => ['xlsx'], 'xls' => ['xls']];
    }

    #[DataProvider('formats')]
    public function test_formulas_are_neutralised(string $extension): void
    {
        $this->signInAsSuperAdministrator();
        foreach (['=1+1', '+1', '-1', '@SUM(A1)'] as $name) {
            Service::factory()->create(['name' => $name]);
        }

        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, $this->export(ListServices::class, $extension));
        $names = $extension === 'csv'
            ? array_map(fn (string $line): string => str_getcsv($line, escape: '')[0], array_slice(file($path, FILE_IGNORE_NEW_LINES), 1))
            : array_column(array_slice(IOFactory::load($path)->getActiveSheet()->toArray(), 1), 0);
        unlink($path);

        sort($names);
        $this->assertSame(["'+1", "'-1", "'=1+1", "'@SUM(A1)"], $names);
    }

    public function test_the_export_follows_the_search(): void
    {
        $this->signInAsSuperAdministrator();
        Service::factory()->createMany([['name' => 'SEO'], ['name' => 'Hosting']]);

        $csv = $this->export(ListServices::class, 'csv', search: 'host');

        $this->assertStringContainsString('Hosting', $csv);
        $this->assertStringNotContainsString('SEO', $csv);
    }

    public function test_passwords_are_never_exported(): void
    {
        $user = $this->signInAsSuperAdministrator();

        $users = $this->export(ListUsers::class, 'csv');
        $log = $this->export(ListAuditLogs::class, 'csv');

        $this->assertStringContainsString($user->email, $users);
        $this->assertStringContainsString('Password: [hidden]', $log);
        foreach ([$users, $log] as $file) {
            $this->assertStringNotContainsString($user->password, $file);
            $this->assertStringNotContainsString('$2y$', $file);
        }
    }

    public function test_the_audit_log_exports_in_every_format(): void
    {
        $this->signInAsSuperAdministrator();

        foreach (SheetFormat::extensions() as $extension) {
            $path = tempnam(sys_get_temp_dir(), 'test');
            file_put_contents($path, $this->export(ListAuditLogs::class, $extension));
            $rows = app(SheetReader::class)->read($path, "log.{$extension}");
            unlink($path);

            $this->assertSame(['Time', 'User', 'Action'], array_slice($rows[1], 0, 3));
            $this->assertGreaterThan(1, count($rows));
        }
    }

    /**
     * @param  class-string  $page
     */
    private function export(string $page, string $extension, ?string $search = null): string
    {
        $response = Livewire::test($page)->searchTable($search)->callAction("export_{$extension}");
        $response->assertFileDownloaded();

        return base64_decode($response->effects['download']['content']);
    }
}
