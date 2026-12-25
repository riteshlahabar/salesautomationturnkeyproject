<?php

namespace Tests\Feature\FullFlow;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** The paid API as our own client sees it. Our client, its spending limit and its log are the real ones. */
class PilotClaude
{
    /** A field that only the answer to this question has. */
    private const array TASKS = [
        'facts' => 'extract', 'conclusions' => 'research', 'technology_gap' => 'score', 'needs' => 'solution', 'statements' => 'proposal',
    ];

    /** @var list<string> Every question that arrived, by task */
    public array $asked = [];

    /** @var list<string> Everything that was sent to it */
    public array $prompts = [];

    /** @var array<string, list<callable|PromiseInterface>> */
    private array $instead = [];

    /** @var array<string, Closure> */
    private array $then = [];

    /** The next question of this kind gets this in place of a good answer. */
    public function willFail(string $task, callable|PromiseInterface $response): static
    {
        $this->instead[$task][] = $response;

        return $this;
    }

    /** Runs once, when this task is asked the next time. Its answer stays good. */
    public function afterwards(string $task, Closure $then): void
    {
        $this->then[$task] = $then;
    }

    public function __invoke(Request $request): mixed
    {
        $body = $request->data();
        $input = $body['messages'][0]['content'];
        $task = $this->task($body, $input);
        $this->asked[] = $task;
        $this->prompts[] = $body['system'].$input;
        $then = $this->then[$task] ?? null;
        unset($this->then[$task]);
        $then?->__invoke();
        $this->instead[$task] ??= [];
        $instead = array_shift($this->instead[$task]);

        if ($instead !== null) {
            return is_callable($instead) ? $instead($request) : $instead;
        }

        return $this->answer(PilotAnswers::for($task, $input), $body);
    }

    /** @param  array<string, mixed>  $data */
    private function answer(array $data, array $body): PromiseInterface
    {
        $text = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return Http::response([
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $text]],
            'usage' => [
                'input_tokens' => intdiv(strlen($body['system'].$body['messages'][0]['content']), 4),
                'output_tokens' => intdiv(strlen($text), 4),
            ],
        ]);
    }

    private function task(array $body, string $input): string
    {
        foreach (self::TASKS as $field => $task) {
            if (isset($body['output_config']['format']['schema']['properties'][$field])) {
                return $task;
            }
        }

        return str_contains($input, '<defects>') ? 'demo_repair' : 'demo';
    }
}
