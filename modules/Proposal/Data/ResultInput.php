<?php

namespace Modules\Proposal\Data;

use Illuminate\Validation\ValidationException;
use Modules\Proposal\Enums\LostReason;
use Modules\Proposal\Enums\ProposalOutcome;
use Modules\Shared\Support\Money;

/** A valid result: won with its money, or lost with its reason, never a mix. */
final readonly class ResultInput
{
    public const int LONGEST_NOTE = 500;

    private function __construct(
        public ProposalOutcome $outcome,
        public ?int $dealValuePaise = null,
        public ?int $advancePaise = null,
        public ?LostReason $lostReason = null,
        public ?string $note = null,
    ) {}

    /** @throws ValidationException for "deal_value" or "advance" */
    public static function won(int $dealValuePaise, int $advancePaise): self
    {
        $errors = array_filter([
            'deal_value' => match (true) {
                $dealValuePaise < 1 => 'The deal value must be more than zero.',
                $dealValuePaise > Money::MAX_PAISE => 'The deal value is too large.',
                default => null,
            },
            'advance' => match (true) {
                $advancePaise < 0 => 'The advance cannot be below zero.',
                $advancePaise > $dealValuePaise => 'The advance cannot be more than the deal value.',
                default => null,
            },
        ]);

        return $errors === []
            ? new self(ProposalOutcome::Won, $dealValuePaise, $advancePaise)
            : throw ValidationException::withMessages($errors);
    }

    /** @throws ValidationException for "note" */
    public static function lost(LostReason $reason, ?string $note): self
    {
        $note = trim((string) $note);
        $error = match (true) {
            $note === '' && $reason === LostReason::Other => 'Write what the other reason is.',
            mb_strlen($note) > self::LONGEST_NOTE => 'The note can be at most '.self::LONGEST_NOTE.' characters.',
            default => null,
        };

        return $error === null
            ? new self(ProposalOutcome::Lost, lostReason: $reason, note: $note === '' ? null : $note)
            : throw ValidationException::withMessages(['note' => $error]);
    }

    /** @return array<string, mixed> By the columns of the table */
    public function values(): array
    {
        return [
            'outcome' => $this->outcome,
            'deal_value_paise' => $this->dealValuePaise,
            'advance_paise' => $this->advancePaise,
            'lost_reason' => $this->lostReason,
            'note' => $this->note,
        ];
    }
}
