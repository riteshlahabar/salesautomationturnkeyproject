<?php

namespace Tests\Unit\Research;

use Modules\Research\Web\HostResolver;
use Modules\Research\Web\UnsafeUrl;
use Modules\Research\Web\UrlGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UrlGuardTest extends TestCase
{
    /** @param  list<string>  $addresses */
    #[DataProvider('addressesThatAreNotPublic')]
    public function test_a_name_that_points_to_our_own_network_is_refused(array $addresses): void
    {
        $this->expectException(UnsafeUrl::class);

        $this->guard($addresses)->check('https://shop.example.com/');
    }

    /** @return array<string, array{list<string>}> */
    public static function addressesThatAreNotPublic(): array
    {
        $addresses = [
            '127.0.0.1', '0.0.0.0', '10.0.0.5', '172.16.0.1', '192.168.1.1', '100.64.0.1', '169.254.169.254', '192.0.2.1',
            '198.18.0.1', '224.0.0.1', '240.0.0.1', '255.255.255.255', '168.63.129.16', '::', '::1', '::ffff:127.0.0.1', '::127.0.0.1',
            'fe80::1', 'fc00::1', 'fd00:ec2::254', 'ff02::1', 'fec0::1', '64:ff9b::7f00:1', '2002:7f00:1::', '2001:db8::1',
        ];

        return ['name not found' => [[]], 'one of two is private' => [['93.184.216.34', '10.0.0.1']]]
            + array_combine($addresses, array_map(fn (string $address): array => [[$address]], $addresses));
    }

    #[DataProvider('urlsThatAreNotWebsites')]
    public function test_an_address_that_is_not_a_normal_website_is_refused(string $url): void
    {
        $this->expectException(UnsafeUrl::class);

        $this->guard(['93.184.216.34'])->check($url);
    }

    /** @return array<string, array{string}> */
    public static function urlsThatAreNotWebsites(): array
    {
        $urls = [
            'file:///etc/passwd', 'ftp://example.com/', 'gopher://example.com/', 'javascript:alert(1)', '//example.com', '',
            'http://127.0.0.1/', 'http://2130706433/', 'http://0x7f.0.0.1/', 'http://0177.0.0.1/', 'http://[::1]/', 'http://localhost/',
            'http://example.com:8080/', 'http://example.com:5432/', 'http://user:pass@example.com/', "http://example.com/\r\nHost: x",
            'http://example.com\\@127.0.0.1/', 'http://example.com#@127.0.0.1:22/ x',
        ];

        return array_combine($urls, array_map(fn (string $url): array => [$url], $urls));
    }

    public function test_capital_letters_and_a_dot_at_the_end_are_the_same_website(): void
    {
        $target = $this->guard(['93.184.216.34'])->check('HTTPS://Shop.Example.com./');

        $this->assertSame('https://shop.example.com', $target->origin);
    }

    public function test_the_address_is_rebuilt_and_keeps_the_first_ip(): void
    {
        $target = $this->guard(['93.184.216.34', '1.1.1.1'])->check('http://Example.com/é?q=ü#top');

        $this->assertSame('http://example.com/%C3%A9?q=%C3%BC', $target->url);
        $this->assertSame(['example.com', 80, '93.184.216.34'], [$target->host, $target->port, $target->ip]);
    }

    /** @param  list<string>  $addresses */
    private function guard(array $addresses): UrlGuard
    {
        return new UrlGuard(new class($addresses) implements HostResolver
        {
            /** @param  list<string>  $addresses */
            public function __construct(private readonly array $addresses) {}

            public function addresses(string $host): array
            {
                return $this->addresses;
            }
        });
    }
}
