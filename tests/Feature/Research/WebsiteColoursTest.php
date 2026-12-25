<?php

namespace Tests\Feature\Research;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use LogicException;
use Modules\Research\Actions\StartResearch;
use Modules\Research\Services\WebsiteColours;

class WebsiteColoursTest extends ResearchTestCase
{
    private const HEAD = '<html><head><title>Asha</title>';

    protected function setUp(): void
    {
        parent::setUp();

        // The first answer for an address counts, so the pages of the test case are forgotten.
        Http::swap(new Factory);
    }

    /** @param  array<string, mixed>  $others */
    private function research(string $page, array $others = []): void
    {
        $this->fakeWebsite(['https://asha.in/' => $page, ...$others]);
        $this->answerEverything();
        $this->app->make(StartResearch::class)->handle($this->business()->id);
    }

    private function css(string $body): mixed
    {
        return Http::response($body, 200, ['Content-Type' => 'text/css; charset=utf-8']);
    }

    public function test_the_colours_are_read_in_the_same_visit_and_kept_with_the_research(): void
    {
        $this->research(
            self::HEAD.'<style>.btn{background:#7a1f2b}</style><link rel="stylesheet" href="/css/style.css?v=2"></head><body style="color:#1155aa">'.self::PAGE,
            ['https://asha.in/css/style.css?v=2' => $this->css('.header{background:#f0c419}.nav{background:#f0c419}')],
        );

        $dossier = $this->dossier();
        $this->assertSame(['#f0c419', '#7a1f2b', '#1155aa'], $dossier->website_colours);
        $this->assertSame($dossier->website_colours, $this->app->make(WebsiteColours::class)->ofBusiness($dossier->business_id));
        $this->assertSame(['https://asha.in/robots.txt', 'https://asha.in/', 'https://asha.in/css/style.css?v=2'], $this->openedAddresses());
        $this->assertThrows(fn () => $dossier->fresh()->update(['website_colours' => []]), LogicException::class);
    }

    public function test_only_a_few_style_files_of_the_website_itself_are_opened(): void
    {
        $links = implode('', array_map(fn (string $href): string => "<link rel='stylesheet' href='{$href}'>", [
            'https://cdn.example/style.css', 'http://127.0.0.1/style.css', '/bootstrap.min.css', '/a.css', '/b.css', '/theme.css',
        ]));

        $this->research(self::HEAD.$links.'</head><body>'.self::PAGE, [
            'https://asha.in/robots.txt' => Http::response("User-agent: *\nDisallow: /a.css"),
            'https://asha.in/theme.css' => Http::response('<p>.header{background:#aa0000}</p>', 200, ['Content-Type' => 'text/html']),
        ]);

        $this->assertSame(['https://asha.in/robots.txt', 'https://asha.in/', 'https://asha.in/theme.css'], $this->openedAddresses());
        $this->assertSame([], $this->dossier()->website_colours);
        $this->assertStringNotContainsString('.css', implode(' ', $this->dossier()->limitations));
    }

    public function test_a_style_file_cannot_lead_into_our_own_network(): void
    {
        $this->fakeWebsite([
            'https://asha.in/' => self::HEAD.'<link rel="stylesheet" href="/style.css"></head><body>'.self::PAGE,
            'https://asha.in/style.css' => Http::response('', 302, ['Location' => 'http://inside.asha.in/']),
        ], ['inside.asha.in' => [['10.0.0.8']]]);
        $this->answerEverything();
        $this->app->make(StartResearch::class)->handle($this->business()->id);

        $this->assertContains('https://asha.in/style.css', $this->openedAddresses());
        $this->assertNotContains('http://inside.asha.in/', $this->openedAddresses());
        $this->assertSame([], $this->dossier()->website_colours);
    }

    public function test_without_a_website_there_are_no_colours(): void
    {
        $this->answerEverything();
        $business = $this->business(['website' => null]);
        $this->app->make(StartResearch::class)->handle($business->id);

        $this->assertSame([], $this->app->make(WebsiteColours::class)->ofBusiness($business->id));
        $this->assertSame([], $this->app->make(WebsiteColours::class)->ofBusiness(999));
    }
}
