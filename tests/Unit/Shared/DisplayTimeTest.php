<?php

namespace Tests\Unit\Shared;

use Illuminate\Support\Carbon;
use Modules\Shared\Support\DisplayTime;
use PHPUnit\Framework\TestCase;

class DisplayTimeTest extends TestCase
{
    public function test_utc_is_shown_as_indian_time(): void
    {
        $this->assertSame('26/12/2026 12:05 AM', DisplayTime::format(Carbon::parse('2026-12-25 18:35:00', 'UTC')));
        $this->assertSame('', DisplayTime::format(null));
    }
}
