<?php

namespace Tests;

use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;

abstract class PanelTestCase extends TestCase
{
    use RefreshDatabase;

    protected function signInAsSuperAdministrator(): User
    {
        return $this->signIn(User::factory()->superAdministrator()->create());
    }

    protected function signInWithMenus(Menu ...$menus): User
    {
        return $this->signIn(User::factory()->withMenus(...$menus)->create());
    }

    protected function signIn(User $user): User
    {
        $this->actingAs($user);

        return $user;
    }

    /**
     * @param  class-string  $listPage
     */
    protected function switchActive(string $listPage, Model $record, bool $active): Testable
    {
        return Livewire::test($listPage)->call('updateTableColumnState', 'is_active', (string) $record->getKey(), $active);
    }

    /**
     * @param  class-string  $listPage
     */
    protected function deleteFromList(string $listPage, Model $record): Testable
    {
        return Livewire::test($listPage)->callAction(TestAction::make('delete')->table($record));
    }

    /**
     * @param  class-string  $listPage
     */
    protected function importCsv(string $listPage, string $csv, string $fileName = 'list.csv'): Testable
    {
        return Livewire::test($listPage)
            ->callAction('import', ['file' => UploadedFile::fake()->createWithContent($fileName, $csv)]);
    }
}
