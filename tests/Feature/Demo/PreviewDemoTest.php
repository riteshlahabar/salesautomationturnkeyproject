<?php

namespace Tests\Feature\Demo;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Demo\Exceptions\DamagedDemoFile;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Services\PublishableDemos;

class PreviewDemoTest extends DemoTestCase
{
    private DemoVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ai->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();
        $this->version = DemoVersion::query()->sole();
    }

    public function test_a_user_with_the_menu_sees_it_shut_off_from_the_app(): void
    {
        $this->signInWithMenus(Menu::Demos);

        $response = $this->get(route('demos.preview', $this->version))->assertOk()
            ->assertStreamedContent(Storage::disk('local')->get($this->version->file_path));

        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'none'", $policy);
        $this->assertStringEndsWith("frame-ancestors 'self'; sandbox allow-scripts", $policy);
        $this->assertStringNotContainsString('unsafe', $policy);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_others_are_kept_out(): void
    {
        $address = route('demos.preview', $this->version);
        $this->get($address)->assertRedirect('/admin/login');

        $this->signInWithMenus(Menu::Services);
        $this->get($address)->assertForbidden();

        $this->signIn(User::factory()->superAdministrator()->create(['is_active' => false]));
        $this->get($address)->assertRedirect('/admin/login');
    }

    public function test_an_address_cannot_be_guessed(): void
    {
        $this->signInWithMenus(Menu::Demos);

        foreach ([(string) $this->version->id, (string) Str::uuid(), 'x'] as $guess) {
            $this->get("/demos/{$guess}")->assertNotFound();
        }

        $this->assertSame('4', $this->version->public_id[14]);
    }

    public function test_a_changed_file_is_never_given_out(): void
    {
        Storage::disk('local')->append($this->version->file_path, '<script>alert(1)</script>');

        $this->assertThrows(fn () => $this->app->make(PublishableDemos::class)->latestFor(self::SOLUTION), DamagedDemoFile::class);
        $this->signInWithMenus(Menu::Demos);
        $this->get(route('demos.preview', $this->version))->assertServerError();
    }
}
