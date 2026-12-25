<?php

namespace Modules\Proposal\Data;

use Modules\Solution\Data\ClientSolution;

/** What we offer and for how much, as it was when a version was made. It comes from the solution only. */
final readonly class Offer
{
    /**
     * @param  list<array{title: string, description: string}>  $needs
     * @param  list<array{name: string, description: string}>  $modules
     * @param  list<array{name: string, description: string, price_paise: int}>  $optionalModules
     * @param  list<array<string, string>>  $impacts
     */
    public function __construct(
        public int $solutionId,
        public string $title,
        public string $summary,
        public array $needs,
        public array $modules,
        public array $optionalModules,
        public array $impacts,
        public int $pricePaise,
    ) {}

    public static function of(ClientSolution $solution): self
    {
        return new self(
            $solution->solutionId,
            $solution->title,
            $solution->summary,
            $solution->needs,
            $solution->modules,
            $solution->optionalModules,
            $solution->impacts,
            $solution->pricePaise,
        );
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['solution_id'],
            $data['title'],
            $data['summary'],
            $data['needs'],
            $data['modules'],
            $data['optional_modules'],
            $data['impacts'],
            $data['price_paise'],
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [...$this->scope(), 'optional_modules' => $this->optionalModules, 'price_paise' => $this->pricePaise];
    }

    /**
     * Everything except prices. While this stays the same, the texts still fit and are not paid for again.
     *
     * @return array<string, mixed>
     */
    public function scope(): array
    {
        return [
            'solution_id' => $this->solutionId,
            'title' => $this->title,
            'summary' => $this->summary,
            'needs' => $this->needs,
            'modules' => $this->modules,
            'optional_modules' => array_map(
                fn (array $module): array => ['name' => $module['name'], 'description' => $module['description']],
                $this->optionalModules,
            ),
            'impacts' => $this->impacts,
        ];
    }
}
