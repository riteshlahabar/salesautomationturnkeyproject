<?php

namespace Modules\Ai\Services;

use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Data\AiRequest;
use Modules\Ai\Data\AiResult;
use Modules\Ai\Data\AiTask;
use Modules\Ai\Data\ClaudeReply;
use Modules\Ai\Enums\AiCallStatus;
use Modules\Ai\Exceptions\AiInvalidAnswer;
use Modules\Ai\Exceptions\AiRefused;
use Modules\Ai\Exceptions\CallFailed;
use Modules\Ai\Models\AiUsage;

/**
 * Asks the paid Claude API. Do not call it inside a database transaction:
 * the month row would stay locked and other jobs would wait for the answer.
 */
class ClaudeClient implements AiClient
{
    /** Room for the text Claude adds to every structured request. */
    private const EXTRA_INPUT_TOKENS = 2000;

    public function __construct(
        private readonly AiSettings $settings,
        private readonly SpendingLedger $ledger,
        private readonly ClaudeTransport $transport,
        private readonly SchemaValidator $validator,
        private readonly EnumCasing $casing,
    ) {}

    public function structured(AiRequest $request): AiResult
    {
        $task = $this->settings->task($request->task);
        $apiKey = $this->settings->apiKey();
        $maxTokens = $task->maxTokens;
        $error = null;

        for ($attempt = 1; $attempt <= config('ai.answer_attempts'); $attempt++) {
            $body = $this->body($request, $task, $maxTokens);
            $usage = $this->ledger->reserve($request, $task, $this->highestCost($body, $task, $maxTokens));
            $startedAt = hrtime(true);

            try {
                $reply = $this->transport->send($body, $apiKey);
            } catch (CallFailed $failure) {
                $this->settleFailure($usage, $failure, $this->milliseconds($startedAt));

                throw $failure->reason;
            }

            [$status, $data, $error] = $this->read($reply, $request->schema);
            $this->settleReply($usage, $task, $reply, $status, $error, $this->milliseconds($startedAt));

            if ($status === AiCallStatus::Succeeded) {
                return new AiResult($data, $usage->id);
            }

            if ($status === AiCallStatus::Refused) {
                throw new AiRefused("Claude declined to answer ({$error}).");
            }

            if ($status === AiCallStatus::CutOff) {
                $maxTokens *= 2;
            }
        }

        throw new AiInvalidAnswer("Claude gave no usable answer ({$error}).");
    }

    /** @return array<string, mixed> */
    private function body(AiRequest $request, AiTask $task, int $maxTokens): array
    {
        return [
            'model' => $task->model,
            'max_tokens' => $maxTokens,
            'system' => $request->system,
            'messages' => [['role' => 'user', 'content' => $request->input]],
            'output_config' => array_filter([
                'effort' => $task->effort,
                'format' => ['type' => 'json_schema', 'schema' => $request->schema],
            ]),
        ];
    }

    /**
     * A token is never shorter than one byte, so the size in bytes is always at least the token count.
     *
     * @param  array<string, mixed>  $body
     */
    private function highestCost(array $body, AiTask $task, int $maxTokens): int
    {
        $bytes = strlen(json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $task->price->cost($bytes + self::EXTRA_INPUT_TOKENS, $maxTokens);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array{AiCallStatus, array<string, mixed>|null, string|null}
     */
    private function read(ClaudeReply $reply, array $schema): array
    {
        if ($reply->stopReason !== 'end_turn') {
            return match ($reply->stopReason) {
                'refusal' => [AiCallStatus::Refused, null, 'refusal '.($reply->refusalCategory ?? 'without category')],
                'max_tokens', 'model_context_window_exceeded' => [AiCallStatus::CutOff, null, $reply->stopReason],
                default => [AiCallStatus::Invalid, null, $reply->stopReason],
            };
        }

        $answer = json_decode($reply->text);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [AiCallStatus::Invalid, null, 'answer is not JSON'];
        }

        $answer = $this->casing->restore($answer, $schema);
        $error = $this->validator->firstError($answer, $schema);

        return $error === null
            ? [AiCallStatus::Succeeded, (array) json_decode(json_encode($answer, JSON_THROW_ON_ERROR), true), null]
            : [AiCallStatus::Invalid, null, $error];
    }

    private function settleReply(AiUsage $usage, AiTask $task, ClaudeReply $reply, AiCallStatus $status, ?string $error, int $durationMs): void
    {
        $isCostKnown = $reply->inputTokens !== null && $reply->outputTokens !== null;

        $this->ledger->settle(
            $usage,
            $status,
            $isCostKnown ? $task->price->cost($reply->inputTokens, $reply->outputTokens) : null,
            $durationMs,
            $reply->retries,
            $reply->inputTokens,
            $reply->outputTokens,
            $error,
        );
    }

    private function settleFailure(AiUsage $usage, CallFailed $failure, int $durationMs): void
    {
        $this->ledger->settle(
            $usage,
            $failure->mayBeCharged ? AiCallStatus::Unknown : AiCallStatus::Failed,
            $failure->mayBeCharged ? null : 0,
            $durationMs,
            $failure->retries,
            error: $failure->getMessage(),
        );
    }

    private function milliseconds(int $startedAt): int
    {
        return intdiv(hrtime(true) - $startedAt, 1_000_000);
    }
}
