<?php

namespace Modules\Proposal\Services;

use Illuminate\Support\Collection;
use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Data\Statement;
use Modules\Proposal\Enums\Section;
use Modules\Research\Models\ResearchClaim;

/** Takes out of the AI's answer what is confidential, has no evidence or is too much. What is left is checked again later. */
class AnswerTidy
{
    private const string DURATION = '/\b(?:\d+|within an?|one|two|three|four|five|six|seven|eight|nine|ten|twelve|few|several)(?:\s*(?:-|–|to|or)\s*\w+)?[\s-]+(?:working |business |calendar )?(?:hours?|days?|weeks?|months?|fortnights?)\b/iu';

    public function __construct(
        private readonly ConfidentialText $confidential,
        private readonly StatementEvidence $evidence,
    ) {}

    /**
     * @param  array<string, mixed>  $answer
     * @param  Collection<int, ResearchClaim>  $claims
     * @param  array<string, string|null>  $details
     */
    public function tidy(array $answer, Collection $claims, array $details): ProposalContent
    {
        return new ProposalContent(
            $this->statements($answer['statements'], $claims, $details),
            $this->confidential->clean($answer['solution'], 600),
            $this->texts($answer['benefits'], 5),
            $this->withoutDurations($this->texts($answer['timeline'], 5)),
            $this->withoutDurations($this->texts($answer['next_steps'], 3)),
        );
    }

    /**
     * @param  list<array{section: string, text: string, basis: list<string>}>  $answers
     * @param  Collection<int, ResearchClaim>  $claims
     * @param  array<string, string|null>  $details
     * @return list<Statement>
     */
    private function statements(array $answers, Collection $claims, array $details): array
    {
        $kept = [];

        foreach ($answers as $answer) {
            $section = Section::from($answer['section']);
            $text = $this->confidential->clean($answer['text'], 230);
            $statement = $this->evidence->statement($section, $text, $answer['basis'], $claims);

            if ($text !== ''
                && count($kept[$section->value] ?? []) < $section->mostStatements()
                && $this->evidence->problem($statement, $claims, $details) === null) {
                $kept[$section->value][] = $statement;
            }
        }

        return array_merge(...array_values($kept));
    }

    /**
     * @param  list<string>  $texts
     * @return list<string>
     */
    private function texts(array $texts, int $most): array
    {
        $clean = array_map(fn (string $text): string => $this->confidential->clean($text, 200), $texts);

        return array_slice(array_values(array_unique(array_filter($clean, filled(...)))), 0, $most);
    }

    /**
     * Nobody has planned the work yet, so a duration of the AI would be a promise out of nothing.
     *
     * @param  list<string>  $texts
     * @return list<string>
     */
    private function withoutDurations(array $texts): array
    {
        return array_values(array_filter($texts, fn (string $text): bool => preg_match(self::DURATION, $text) !== 1));
    }
}
