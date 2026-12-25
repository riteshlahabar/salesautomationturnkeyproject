<?php

namespace Tests\Feature\FullFlow;

use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Modules\Leads\Filament\Resources\Uploads\Pages\ListUploads;
use Modules\Leads\Models\Business;
use Modules\Leads\Support\BusinessFields;
use Modules\Proposal\Models\Proposal;
use Modules\Research\Web\HostResolver;
use Modules\Shared\Sheets\SheetFormat;
use Modules\Shared\Sheets\SheetWriter;
use Tests\PanelTestCase;

/** All modules together with a real queue. Only Claude, the portal and the websites are not real. */
abstract class FullFlowTestCase extends PanelTestCase
{
    protected PilotClaude $claude;

    protected PilotPortal $portal;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'queue.default' => 'database',
            'ai.api_key' => 'test-key',
            'ai.monthly_limit_usd_cents' => 5000,
            'intentscore.url' => PilotPortal::ADDRESS,
            'intentscore.token' => 'secret-test-token',
        ]);
        Storage::fake('local');
        Sleep::fake();
        $this->seed(DatabaseSeeder::class);
        $this->fakeInternet();
        $this->signInAsSuperAdministrator();
        Filament::setCurrentPanel('admin');
    }

    private function fakeInternet(): void
    {
        $this->claude = new PilotClaude;
        $this->portal = new PilotPortal;
        Http::preventStrayRequests();
        Http::fake([
            'https://api.anthropic.com/*' => ($this->claude)(...),
            PilotPortal::ADDRESS.'/*' => ($this->portal)(...),
            '*/robots.txt' => Http::response('', 404),
            'https://*.example/*' => Http::response(PilotAnswers::PAGE, 200, ['Content-Type' => 'text/html; charset=utf-8']),
        ]);
        $this->app->instance(HostResolver::class, new class implements HostResolver
        {
            public function addresses(string $host): array
            {
                return ['93.184.216.34'];
            }
        });
    }

    /** @param  list<array<string, string>>  $businesses  By field; what is left out is empty */
    protected function upload(array $businesses): void
    {
        $path = tempnam(sys_get_temp_dir(), 'flow');
        $empty = array_fill_keys(BusinessFields::keys(), '');
        app(SheetWriter::class)->write(
            SheetFormat::Xlsx,
            $path,
            BusinessFields::headings(),
            array_map(fn (array $business): array => array_values([...$empty, ...$business]), $businesses),
        );

        Livewire::test(ListUploads::class)
            ->callAction('upload', ['file' => UploadedFile::fake()->createWithContent('leads.xlsx', (string) file_get_contents($path))])
            ->assertHasNoActionErrors();
        unlink($path);
    }

    /** @return array<string, string> */
    protected function dairy(string $name = 'Asha Dairy', string $mobile = '9000000001', string $website = 'asha.example'): array
    {
        return [
            'business_name' => $name, 'contact_person' => 'Asha Patil', 'mobile' => $mobile, 'website' => $website,
            'business_type' => 'Dairy', 'city_village' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411038',
        ];
    }

    /** A real worker, until nothing is left that can run now. Nobody is signed in there. */
    protected function work(): void
    {
        $user = Auth::user();
        Auth::forgetGuards();
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--queue' => 'uploads,default', '--sleep' => 0, '--memory' => 512])->run();
        $this->signIn($user);
    }

    protected function queued(): int
    {
        return DB::table('jobs')->count();
    }

    protected function business(string $name = 'Asha Dairy'): Business
    {
        return Business::query()->where('business_name', $name)->sole();
    }

    protected function proposal(): Proposal
    {
        return Proposal::query()->sole();
    }
}
