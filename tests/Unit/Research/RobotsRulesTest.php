<?php

namespace Tests\Unit\Research;

use Modules\Research\Web\RobotsRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RobotsRulesTest extends TestCase
{
    #[DataProvider('files')]
    public function test_it_follows_the_file(string $file, string $path, bool $isAllowed): void
    {
        $this->assertSame($isAllowed, (new RobotsRules($file, 'AutoSalesResearchBot'))->allows($path));
    }

    /** @return array<string, array{string, string, bool}> */
    public static function files(): array
    {
        return [
            'empty file' => ['', '/', true],
            'everything closed' => ["User-agent: *\nDisallow: /", '/', false],
            'empty disallow is open' => ["User-agent: *\nDisallow:", '/a', true],
            'only a folder closed' => ["User-agent: *\nDisallow: /admin", '/about', true],
            'longest rule wins' => ["User-agent: *\nDisallow: /a\nAllow: /a/open", '/a/open/1', true],
            'own group wins over star' => ["User-agent: *\nDisallow:\n\nUser-agent: autosalesresearchbot\nDisallow: /", '/', false],
            'group for others does not count' => ["User-agent: Googlebot\nDisallow: /", '/', true],
            'group with two names' => ["User-agent: Googlebot\nUser-agent: *\nDisallow: /x", '/x', false],
            'star and end sign' => ["User-agent: *\nDisallow: /*.php$", '/a/b.php', false],
            'end sign needs the end' => ["User-agent: *\nDisallow: /*.php$", '/a.php?x=1', true],
            'comment, capitals and windows lines' => ["\xEF\xBB\xBFUSER-AGENT: * # all\r\nDISALLOW: / # no\r\n", '/', false],
        ];
    }
}
