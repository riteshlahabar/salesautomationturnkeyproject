<?php

namespace Tests\Feature\Health;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class LongJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public function handle(): void {}
}
