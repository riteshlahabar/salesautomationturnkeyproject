<?php

namespace Modules\Ai\Testing;

use LogicException;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Data\AiRequest;
use Modules\Ai\Data\AiResult;
use Modules\Ai\Exceptions\AiException;
use Modules\Ai\Services\SchemaValidator;

/** For tests: gives prepared answers, in order, and never calls the paid API. */
class FakeAiClient implements AiClient
{
    /** @var list<AiRequest> */
    public array $requests = [];

    /** @var array<string, list<array<string, mixed>|AiException>> */
    private array $answers = [];

    /** @param  array<string, mixed>|AiException  $answer */
    public function willAnswer(string $task, array|AiException $answer): static
    {
        $this->answers[$task][] = $answer;

        return $this;
    }

    public function structured(AiRequest $request): AiResult
    {
        $this->requests[] = $request;
        $this->answers[$request->task] ??= [];
        $answer = array_shift($this->answers[$request->task])
            ?? throw new LogicException("No fake AI answer prepared for \"{$request->task}\".");

        if ($answer instanceof AiException) {
            throw $answer;
        }

        $error = (new SchemaValidator)->firstError(json_decode(json_encode($answer, JSON_THROW_ON_ERROR)), $request->schema);

        if ($error !== null) {
            throw new LogicException("The fake AI answer for \"{$request->task}\" does not fit the schema: {$error}");
        }

        return new AiResult($answer, count($this->requests));
    }

    /** @return list<AiRequest> */
    public function requestsFor(string $task): array
    {
        return array_values(array_filter($this->requests, fn (AiRequest $request): bool => $request->task === $task));
    }
}
