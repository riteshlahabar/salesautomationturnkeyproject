<?php

namespace Tests\Unit\Leads;

use Modules\Leads\Support\WebsiteAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WebsiteAddressTest extends TestCase
{
    private const array SHARED = ['facebook.com', 'google.com'];

    #[DataProvider('addresses')]
    public function test_it_gives_a_full_address_or_nothing(string $typed, ?string $expected): void
    {
        $this->assertSame($expected, WebsiteAddress::normalise($typed));
    }

    public static function addresses(): array
    {
        return [
            ['Example.COM', 'https://example.com'],
            ['http://www.Example.com/', 'http://www.example.com'],
            ['https://example.com/Shop?id=2#top', 'https://example.com/Shop?id=2'],
            ['example.co.in:8080/a', 'https://example.co.in:8080/a'],
            ['https://मराठी.भारत', 'https://xn--d2b1ag0dl.xn--h2brj9c'],
            ['', null],
            ['-', null],
            ['...', null],
            ['https://./', null],
            ['NA', null],
            ['two words.com', null],
            ['a.com,b.com', null],
            ['javascript:alert(1)', null],
            ['javascript://example.com/%0aalert(1)', null],
            ['ftp://example.com', null],
            ['https://user:pass@example.com', null],
            ['https://example.com/"><script>', null],
            ['192.168.1.1', null],
            ['localhost', null],
            [str_repeat('a', 300).'.com', null],
        ];
    }

    #[DataProvider('domains')]
    public function test_only_the_businesss_own_domain_identifies_it(?string $website, ?string $expected): void
    {
        $this->assertSame($expected, WebsiteAddress::ownDomain($website, self::SHARED));
    }

    public static function domains(): array
    {
        return [
            ['https://www.example.com/about', 'example.com'],
            ['http://EXAMPLE.com', 'example.com'],
            ['shop.example.com', 'shop.example.com'],
            ['facebook.com/ganesh', null],
            ['https://m.facebook.com/ganesh', null],
            ['https://sites.google.com/view/ganesh', null],
            ['notfacebook.com', 'notfacebook.com'],
            ['not a website', null],
            [null, null],
        ];
    }
}
