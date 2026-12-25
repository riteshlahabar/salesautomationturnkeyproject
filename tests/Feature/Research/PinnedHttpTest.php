<?php

namespace Tests\Feature\Research;

use Carbon\CarbonImmutable;
use Modules\Research\Web\PageNotRead;
use Modules\Research\Web\PinnedHttp;
use Modules\Research\Web\SafeTarget;
use Modules\Research\Web\WebResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Uses a real server on this computer, because a faked answer cannot show where cURL really connects. */
class PinnedHttpTest extends TestCase
{
    private static ?Process $server = null;

    private static int $port;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$port = (int) explode(':', stream_socket_get_name($socket, false))[1];
        fclose($socket);

        self::$server = new Process([(new PhpExecutableFinder)->find(), '-S', '127.0.0.1:'.self::$port, __DIR__.'/../../Fixtures/local-website.php']);
        self::$server->start();

        for ($try = 0; $try < 50 && ! @fsockopen('127.0.0.1', self::$port); $try++) {
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        self::$server?->stop(0);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['research.website.max_bytes' => 1000]);
    }

    public function test_it_connects_to_the_checked_ip_and_never_looks_the_name_up_again(): void
    {
        // The name does not exist in DNS, so an answer proves that the given IP address was used.
        $response = $this->open('/');

        $this->assertSame(200, $response->status);
        $this->assertStringContainsString('host=pinned.invalid', $response->body);
        $this->assertStringContainsString('agent=AutoSalesResearchBot/1.0', $response->body);
    }

    public function test_a_proxy_from_the_environment_is_not_used(): void
    {
        putenv('http_proxy=http://127.0.0.1:1');

        try {
            $this->assertSame(200, $this->open('/')->status);
        } finally {
            putenv('http_proxy');
        }
    }

    public function test_a_redirect_is_returned_and_not_followed(): void
    {
        $response = $this->open('/redirect');

        $this->assertSame([302, 'http://127.0.0.1:1/secret'], [$response->status, $response->location]);
    }

    public function test_a_packed_page_is_unpacked(): void
    {
        $this->assertSame('small page', $this->open('/zipped')->body);
    }

    #[DataProvider('pagesThatAreTooMuch')]
    public function test_too_much_data_is_refused(string $path): void
    {
        $this->expectException(PageNotRead::class);

        $this->open($path);
    }

    /** @return array<string, array{string}> */
    public static function pagesThatAreTooMuch(): array
    {
        return ['size known' => ['/large'], 'size not told' => ['/large-without-length'], 'small file, huge content' => ['/zip-bomb']];
    }

    public function test_a_slow_page_is_stopped_at_the_deadline(): void
    {
        $startedAt = microtime(true);

        try {
            $this->open('/slow', seconds: 1);
            $this->fail('The slow page was read.');
        } catch (PageNotRead) {
            $this->assertLessThan(2.5, microtime(true) - $startedAt);
        }
    }

    private function open(string $path, int $seconds = 10): WebResponse
    {
        $origin = 'http://pinned.invalid:'.self::$port;

        return (new PinnedHttp)->get(
            new SafeTarget($origin, $origin.$path, 'pinned.invalid', self::$port, '127.0.0.1'),
            CarbonImmutable::now()->addSeconds($seconds),
        );
    }
}
