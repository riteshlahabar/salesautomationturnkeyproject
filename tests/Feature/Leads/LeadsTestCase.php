<?php

namespace Tests\Feature\Leads;

use Illuminate\Support\Facades\Event;
use Modules\Leads\Events\BusinessAdded;
use Tests\TestCase;

abstract class LeadsTestCase extends TestCase
{
    /** Without the listeners of other modules: research would open the website of each new business. */
    protected function setUp(): void
    {
        parent::setUp();

        Event::forget(BusinessAdded::class);
    }
}
