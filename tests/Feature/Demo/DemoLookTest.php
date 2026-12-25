<?php

namespace Tests\Feature\Demo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Modules\Demo\Actions\StartDemo;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Design\Design;
use Modules\Demo\Design\DesignChooser;
use Modules\Demo\Design\Style;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Models\DemoVersion;
use Modules\Leads\Models\Business;
use Modules\Research\Models\ResearchDossier;

class DemoLookTest extends DemoTestCase
{
    /** @param  list<string>|null  $colours */
    private function website(?array $colours, int $version = 1, bool $isRead = true): void
    {
        ResearchDossier::create([
            'business_id' => $this->business->id, 'version' => $version, 'status' => 'running', 'limitations' => [],
            'website_read_at' => $isRead ? now() : null, 'website_colours' => $colours,
        ]);
    }

    /** @param  list<string>  $kinds */
    private function choose(array $kinds = [], int $screens = 3, ?Business $business = null): Design
    {
        $spec = new DemoSpec(1, 1, 'x', 'x', array_fill(0, $screens, ['name' => 'x', 'purpose' => '', 'elements' => []]), [], [], $kinds);

        return $this->app->make(DesignChooser::class)->choose($business ?? $this->business, $spec);
    }

    public function test_the_colours_of_the_website_are_used_and_saved_with_the_version(): void
    {
        $this->website(['#7a1f2b', '#f0c419']);
        $this->ai->willAnswer('demo', DemoContent::answer());

        $this->solutionIsReady();

        $version = DemoVersion::query()->sole();
        $this->assertSame(['#7a1f2b', '#f0c419', 'website', 'food', 'office'], array_values(array_intersect_key($version->design, array_flip(['brand', 'accent', 'colours_from', 'trade', 'solution']))));
        $this->assertSame(Style::from($version->design['style'])->settings(), array_intersect_key($version->design, Style::Care->settings()));
        $this->assertStringContainsString(':root{--brand:#7a1f2b;--on-brand:#ffffff;', Storage::disk('local')->get($version->file_path));
        $this->assertTrue($version->is_publishable);
    }

    public function test_values_that_are_no_colours_never_reach_the_page(): void
    {
        $this->website(['red;}body{background:url(//evil.example)}', 'rgba(1,2,3,.5)', '#12345g']);

        $design = $this->choose();

        $this->assertFalse($design->isFromWebsite);
        $this->assertContains($design->brand->hex(), array_column($design->trade->colours(), 0));
    }

    public function test_a_pale_background_is_not_the_brand_when_there_is_a_stronger_colour(): void
    {
        $this->website(['#fdf0d5', '#780000']);
        $this->assertSame(['#780000', '#fdf0d5'], [$this->choose()->brand->hex(), $this->choose()->accent->hex()]);

        $this->website(['#fdf0d5'], 2);
        $this->assertSame(['#fdf0d5', '#fdf0d5'], [$this->choose()->brand->hex(), $this->choose()->accent->hex()]);
    }

    public function test_the_newest_research_that_read_the_website_counts(): void
    {
        $this->website(['#780000']);
        $this->website(['#003049'], 2);
        $this->website(null, 3, isRead: false);
        $this->assertSame('#003049', $this->choose()->brand->hex());

        $this->website([], 4);
        $this->assertFalse($this->choose()->isFromWebsite);
    }

    public function test_the_style_fits_the_solution_and_the_number_of_screens(): void
    {
        $this->assertContains($this->choose(['ecommerce', 'crm'])->style, [Style::Storefront, Style::Studio]);
        $this->assertContains($this->choose(['customer_portal'])->style, [Style::Care, Style::Studio]);
        $this->assertContains($this->choose(['crm'])->style, [Style::Office, Style::Care]);
        $this->assertSame(Style::Care, $this->choose(['website'], 6)->style);
        $this->assertSame(Style::Office, $this->choose(['erp'], 8)->style);
        $this->assertEquals($this->choose(['erp']), $this->choose(['erp']));

        $factory = Business::factory()->create(['business_type' => 'Steel factory']);
        $this->assertContains($this->choose(['erp'], business: $factory)->style, [Style::Office, Style::Workshop]);
    }

    public function test_businesses_of_one_trade_after_each_other_look_different(): void
    {
        $looks = [];

        foreach (range(1, 4) as $number) {
            $look = $this->choose(['crm'], business: Business::factory()->create(['business_type' => 'Dairy']));
            $looks[] = $look->style->value.$look->brand->hex();
        }

        $this->assertCount(4, array_unique($looks));
    }

    public function test_a_repair_keeps_the_look_even_when_the_website_changed(): void
    {
        $this->website(['#780000']);
        $broken = DemoContent::answer();
        $broken['welcome'] = 'It is free of charge.';
        $this->ai->willAnswer('demo', $broken);
        config(['demo.max_repairs' => 0]);
        $this->solutionIsReady();
        // As if the work stopped before the repair.
        $this->demo()->update(['status' => DemoStatus::Failed]);
        $this->website(['#003049'], 2);
        config(['demo.max_repairs' => 1]);
        $this->ai->willAnswer('demo_repair', [...DemoContent::repair(), 'welcome' => 'Every order on one screen.']);

        $this->app->make(StartDemo::class)->handle(self::SOLUTION);

        [$first, $second] = DemoVersion::query()->orderBy('version')->get()->all();
        $this->assertSame($first->design, $second->design);
        $this->assertTrue($second->is_publishable);
    }

    public function test_an_old_version_stays_as_it_is_and_one_without_a_file_gets_a_look(): void
    {
        $this->ai->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();
        // As versions were saved before looks were kept.
        DB::table('demo_versions')->update(['design' => null]);
        $before = (array) DB::table('demo_versions')->sole();
        $html = Storage::disk('local')->get($before['file_path']);
        $this->demo()->update(['status' => DemoStatus::Running]);

        $this->app->make(StartDemo::class)->handle(self::SOLUTION);

        $this->assertSame([$before, $html], [(array) DB::table('demo_versions')->sole(), Storage::disk('local')->get($before['file_path'])]);
        $this->assertThrows(fn () => DemoVersion::query()->sole()->update(['design' => ['style' => 'care']]), LogicException::class);

        DB::table('demo_versions')->update(['file_path' => null, 'file_hash' => null, 'is_publishable' => null]);
        $this->demo()->update(['status' => DemoStatus::Running]);
        $this->app->make(StartDemo::class)->handle(self::SOLUTION);
        $this->assertSame(['food', true], [DemoVersion::query()->sole()->design['trade'], DemoVersion::query()->sole()->is_publishable]);
    }
}
