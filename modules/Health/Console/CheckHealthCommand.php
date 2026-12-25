<?php

namespace Modules\Health\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Data\HealthResult;
use Throwable;

/** For people and scripts on the server. It has no web page: outside, /up only says if the app answers. */
class CheckHealthCommand extends Command
{
    protected $signature = 'health:check {--only= : Names with a comma between them, for example database,worker}';

    protected $description = 'Check the database, queue, worker, failed jobs, disk and last backup';

    /** @param  iterable<HealthCheck>  $checks */
    public function __construct(private readonly iterable $checks)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $checks = collect($this->checks)->keyBy(fn (HealthCheck $check): string => $check->name());
        $only = array_filter(explode(',', (string) $this->option('only')));
        $unknown = array_diff($only, $checks->keys()->all());

        if ($unknown !== []) {
            $this->error('Unknown check. Use: '.$checks->keys()->implode(', '));

            return self::INVALID;
        }

        $results = ($only === [] ? $checks : $checks->only($only))->map($this->result(...));
        $results->each(fn (HealthResult $result, string $name) => $this->line(($result->isOk ? 'ok      ' : 'NOT OK  ')."{$name}: {$result->text}"));
        $wrong = $results->reject(fn (HealthResult $result): bool => $result->isOk);

        if ($wrong->isEmpty()) {
            return self::SUCCESS;
        }

        Log::error('Health: not ok.', $wrong->map(fn (HealthResult $result): string => $result->text)->all());

        return self::FAILURE;
    }

    private function result(HealthCheck $check): HealthResult
    {
        try {
            return $check->run();
        } catch (Throwable) {
            return new HealthResult(false, 'cannot be checked');
        }
    }
}
