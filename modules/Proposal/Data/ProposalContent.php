<?php

namespace Modules\Proposal\Data;

use Modules\Proposal\Enums\Section;

/** The texts of a proposal that the AI writes and a person can change. Never holds a price or the scope. */
final readonly class ProposalContent
{
    /**
     * @param  list<Statement>  $statements
     * @param  list<string>  $benefits
     * @param  list<string>  $timeline
     * @param  list<string>  $nextSteps
     */
    public function __construct(
        public array $statements,
        public string $solution,
        public array $benefits,
        public array $timeline,
        public array $nextSteps,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            array_map(Statement::fromArray(...), $data['statements']),
            $data['solution'],
            $data['benefits'],
            $data['timeline'],
            $data['next_steps'],
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'statements' => array_map(fn (Statement $statement): array => $statement->toArray(), $this->statements),
            'solution' => $this->solution,
            'benefits' => $this->benefits,
            'timeline' => $this->timeline,
            'next_steps' => $this->nextSteps,
        ];
    }

    /** @return list<Statement> */
    public function in(Section $section): array
    {
        return array_values(array_filter($this->statements, fn (Statement $statement): bool => $statement->section === $section));
    }

    /** @return list<string> */
    public function texts(): array
    {
        return [
            ...array_map(fn (Statement $statement): string => $statement->text, $this->statements),
            $this->solution,
            ...$this->benefits,
            ...$this->timeline,
            ...$this->nextSteps,
        ];
    }
}
