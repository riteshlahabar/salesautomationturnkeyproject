<?php

namespace Tests\Unit\Research;

use Modules\Research\Web\StyleColours;
use PHPUnit\Framework\TestCase;

class StyleColoursTest extends TestCase
{
    public function test_the_colours_that_carry_the_page_come_first(): void
    {
        $css = <<<'CSS'
            /* a{color:#00ff00} */
            body{background:#fff;color:#333}
            @media (min-width:600px){.header{background-color:#7A1F2B;color:#fff}.btn{background:rgb(122, 31, 43)}}
            .btn-second{background:#f0c419}
            a{color:#1155aa}
            CSS;

        $this->assertSame(['#7a1f2b', '#f0c419', '#1155aa'], $this->find($css));
        $this->assertSame('#1155aa', $this->find($css, '#1155AA')[0]);
    }

    public function test_messages_other_companies_kits_and_greys_are_no_brand(): void
    {
        $css = <<<'CSS'
            :root{--bs-primary:#0d6efd;--wp--preset--color--vivid-red:#cf2e2e;--brand-main:#5b21b6}
            .whatsapp-button{background:#25d366}.alert-danger{color:#aa0000}.has-pale-pink-background-color{background-color:#f78da7}
            .btn{background:#007bff}.header{background:#222428}
            CSS;

        $this->assertSame(['#5b21b6'], $this->find($css));
    }

    public function test_only_strict_values_come_out_and_at_most_five_different_ones(): void
    {
        $this->assertSame([], $this->find('a{color:rgba(200,0,0,.5);background:url(data:x#aa0000x);fill:#aa000080}b{color:red;border:hsl(1 2% 3%)}'));
        $this->assertSame([], $this->find('', 'red;}body{x:y'));
        $this->assertSame(['#aa0000'], $this->find('a{color:#aa0000}b{color:#aa0808}'));
        $this->assertCount(5, $this->find('a{color:#aa0000}b{color:#00aa00}c{color:#0000aa}d{color:#aaaa00}e{color:#00aaaa}f{color:#aa00aa}'));
    }

    public function test_broken_and_very_large_styles_do_no_harm(): void
    {
        $start = microtime(true);

        foreach ([str_repeat('a', 1_500_000), str_repeat('{', 500_000), str_repeat('/*', 500_000), str_repeat('a{color:', 200_000), str_repeat('x{color:#aa0000}', 90_000)] as $css) {
            $this->assertLessThanOrEqual(1, count($this->find($css)));
        }

        $this->assertLessThan(10, microtime(true) - $start);
    }

    /** @return list<string> */
    private function find(string $css, string $themeColour = ''): array
    {
        return (new StyleColours)->find($themeColour, $css);
    }
}
