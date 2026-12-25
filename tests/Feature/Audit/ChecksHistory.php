<?php

namespace Tests\Feature\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use LogicException;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Models\AiUsage;
use Modules\Ai\Services\ClaudeClient;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Models\AuditLog;

trait ChecksHistory
{
    /**
     * The real client with a pretend API, so there are real AI runs. Earlier pretend answers are forgotten.
     *
     * @param  list<array<string, mixed>>  $answers  In order
     */
    protected function answerAsClaude(array $answers): void
    {
        config(['ai.api_key' => 'test-key', 'ai.monthly_limit_usd_cents' => '100000']);
        $this->app->bind(AiClient::class, ClaudeClient::class);
        Http::swap(new Factory($this->app->make('events')));
        Http::preventStrayRequests();
        $sequence = Http::sequence();

        foreach ($answers as $answer) {
            $sequence->push([
                'stop_reason' => 'end_turn',
                'content' => [['type' => 'text', 'text' => json_encode($answer)]],
                'usage' => ['input_tokens' => 100, 'output_tokens' => 10],
            ]);
        }

        Http::fake([config('ai.url') => $sequence]);
    }

    /**
     * @param  array<string, array{string, string}>  $expected  Result => task and prompt version of its run
     */
    protected function assertMadeByAi(Model $record, array $expected): void
    {
        $entries = AuditLog::query()->where('action', AuditAction::MadeByAi)
            ->where(['record_type' => $record->auditType(), 'record_id' => $record->getKey()])
            ->orderBy('id')->get();
        $runs = [];

        foreach ($entries as $entry) {
            $run = AiUsage::query()->findOrFail($entry->new_values['ai_run']);
            $runs[$entry->new_values['result']] = [$run->task, $run->prompt_version];
            $this->assertSame(config("ai.tasks.{$run->task}.model"), $run->model);
            $this->assertNotNull($entry->created_at);
            $this->assertNull($entry->user_id);
            $this->assertStringContainsString("(version {$record->version})", $entry->record_name);
        }

        $this->assertSame($expected, $runs);
    }

    /** @param  array<string, mixed>  $change */
    protected function assertCannotBeChanged(Model $record, array $change): void
    {
        $before = $record->newQuery()->toBase()->find($record->getKey());
        $attempts = [
            fn () => $record->fresh()->forceFill($change)->save(),
            fn () => $record->fresh()->delete(),
            fn () => $record::query()->update($change),
            fn () => $record::query()->delete(),
            fn () => $record::query()->truncate(),
        ];

        foreach ($attempts as $number => $attempt) {
            try {
                $attempt();
                $this->fail($record::class." was changed by attempt {$number}.");
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertEquals($before, $record->newQuery()->toBase()->find($record->getKey()));
    }
}
