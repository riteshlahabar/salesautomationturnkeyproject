<?php

namespace Tests\Feature\Shared;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\ListMinimumPrices;
use Modules\Catalogue\Filament\Resources\Services\Pages\ListServices;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Sheets\MinimumPriceSheet;
use Modules\Catalogue\Sheets\ServiceSheet;
use Modules\Shared\Sheets\ImportFailed;
use Modules\Shared\Sheets\ImportSheet;
use Modules\Shared\Sheets\SheetImport;
use Modules\Shared\Sheets\SheetLimits;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PanelTestCase;

class SheetImportTest extends PanelTestCase
{
    private const string REFUSED = 'Nothing was imported. Correct the file and try again.';

    public function test_new_rows_are_added_and_known_rows_updated(): void
    {
        $this->signInAsSuperAdministrator();
        $price = MinimumPrice::factory()->create(['solution' => 'CRM', 'minimum_price_paise' => 100]);
        MinimumPrice::factory()->create(['solution' => 'Same', 'minimum_price_paise' => 5_000_000]);

        $this->importCsv(ListMinimumPrices::class, "Solution*,Minimum price (₹)*,Active\ncrm,\"1,50,000\",No\nSame,50000,Yes\nNew,25000.50,\n")
            ->assertNotified('Import finished');

        $this->assertSame(15_000_000, $price->refresh()->minimum_price_paise);
        $this->assertFalse($price->is_active);
        $this->assertDatabaseHas('minimum_prices', ['solution' => 'New', 'minimum_price_paise' => 2_500_050, 'is_active' => true]);
        $this->assertDatabaseCount('minimum_prices', 3);
    }

    public function test_one_wrong_row_undoes_everything_and_every_wrong_row_is_named(): void
    {
        $errors = $this->errors(new MinimumPriceSheet, "Solution,Minimum price (₹),Active\nGood,50000,Yes\n,100,Yes\nBad,free,Yes\nOff,100,maybe\ngood,1,Yes\n");

        $this->assertSame([
            'Row 3: The solution field is required.',
            'Row 4: The minimum price (₹) must be an amount in rupees, like 50000 or 1,50,000.',
            'Row 5: The active field must be true or false.',
            'Row 6: This is the same solution as row 2.',
        ], $errors);
        $this->assertDatabaseEmpty('minimum_prices');
        $this->assertDatabaseMissing('audit_logs', ['record_type' => 'Minimum price']);
    }

    #[DataProvider('wrongFiles')]
    public function test_wrong_files_are_refused(string $content, string $fileName, string $message): void
    {
        $this->assertStringContainsString($message, $this->errors(new ServiceSheet, $content, $fileName)[0]);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function wrongFiles(): array
    {
        return [
            'empty' => ['', 'a.csv', 'empty'],
            'other type' => ["Name\nA\n", 'a.php', 'CSV, XLSX or XLS'],
            'text named xlsx' => ["Name\nA\n", 'a.xlsx', 'not a real XLSX'],
            'text named xls' => ["Name\nA\n", 'a.xls', 'not a real XLS'],
            'zip named csv' => ["PK\x03\x04", 'a.csv', 'not a real CSV'],
            'too large' => [str_repeat('a', SheetLimits::MAX_KILOBYTES * 1024 + 1), 'a.csv', 'larger than 2 MB'],
            'too many rows' => ["Name\n".implode("\n", range(1, SheetLimits::MAX_ROWS + 1)), 'a.csv', 'more than 1000 rows'],
            'headings only' => ["Name\n", 'a.csv', 'no rows'],
            'unknown heading' => ["Name,Colour\nA,Red\n", 'a.csv', 'Colour'],
            'missing heading' => ["Description\nA\n", 'a.csv', '"Name" is missing'],
        ];
    }

    public function test_a_formula_in_excel_is_refused_not_calculated(): void
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([['Name'], ['=WEBSERVICE("http://example.com")']]);
        $path = tempnam(sys_get_temp_dir(), 'test');
        (new Xlsx($book))->setPreCalculateFormulas(false)->save($path);
        $content = file_get_contents($path);
        unlink($path);

        $this->assertStringContainsString('has a formula', $this->errors(new ServiceSheet, $content, 'a.xlsx')[0]);
    }

    public function test_the_upload_is_removed_after_success_and_failure(): void
    {
        $this->signInAsSuperAdministrator();

        $this->importCsv(ListServices::class, "Name\nSEO\n")->assertNotified('Import finished');
        $this->assertNoUploadsLeft();

        $this->importCsv(ListServices::class, "Name,Wrong\nSEO,1\n")->assertNotified(self::REFUSED);
        $this->assertNoUploadsLeft();
    }

    public function test_the_import_box_needs_a_file_of_the_right_type(): void
    {
        $this->signInAsSuperAdministrator();

        Livewire::test(ListServices::class)
            ->callAction('import')
            ->assertHasFormErrors(['file' => 'required']);
        $this->importCsv(ListServices::class, "Name\nSEO\n", 'services.php')->assertHasErrors();

        $this->assertDatabaseEmpty('services');
    }

    public function test_the_import_checks_the_rights_of_the_person(): void
    {
        $errors = $this->errors(new ServiceSheet, "Name\nSEO\n", user: User::factory()->withMenus(Menu::Components)->create());

        $this->assertSame(['Row 2: You are not allowed to change this record.'], $errors);
        $this->assertDatabaseEmpty('services');
    }

    public function test_the_upload_address_needs_a_login(): void
    {
        $this->post(app(GenerateSignedUploadUrl::class)->forLocal(), [
            'files' => [UploadedFile::fake()->createWithContent('a.csv', 'Name')],
        ])->assertRedirect('/admin/login');
    }

    /**
     * @return non-empty-list<string>
     */
    private function errors(SheetImport $sheet, string $content, string $fileName = 'a.csv', ?User $user = null): array
    {
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, $content);

        try {
            app(ImportSheet::class)->handle($user ?? User::factory()->superAdministrator()->create(), $sheet, $path, $fileName);
        } catch (ImportFailed $failed) {
            return $failed->errors;
        } finally {
            unlink($path);
        }

        $this->fail('The file was accepted.');
    }

    private function assertNoUploadsLeft(): void
    {
        $this->assertSame([], Storage::disk(FileUploadConfiguration::disk())->allFiles());
    }
}
