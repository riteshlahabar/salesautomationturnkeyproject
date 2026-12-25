<?php

namespace Modules\Solution\Prompts;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Ai\Data\AiRequest;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Research\Prompts\PromptData;
use Modules\Solution\Data\ActiveCatalogue;
use Modules\Solution\Support\Reference;

/** Amounts of money are never sent: the AI cannot repeat or follow what it does not know. */
class SolutionPrompt
{
    public const string TASK = 'solution';

    private const string VERSION = 'solution-v2';

    private const string SYSTEM = <<<'TEXT'
        You are the solution architect of Turnkey, an Indian software company. You design one solution for one business from research about it.
        You get claims and technology opportunities from the research, and the catalogue of what Turnkey can deliver.

        1. "needs": at most 8 needs the solution answers, the strongest first. Each one names the opportunities and claims it rests on.
           A need that rests on nothing in the research is left out.
        2. "modules": at most 12 modules that together form the smallest complete solution. Every module answers at least one need.
           Prefer one connected system over separate tools. Login, roles and administration belong to it when they are needed.
           "optional_modules": at most 5 useful additions that the solution works without. Never count them in the main solution.
        3. "fit" says how a module is made:
           ready = the component is used as it is; configure = only settings; customise = the component is changed;
           third_party = an outside service does the work; new_work = it has to be built.
           Use only ids from the catalogue. A component marked prototype-only, simulated or research-stage is not a product yet: new_work.
           Read the limitations of a component. When nothing in the catalogue fits, use "" and new_work.
        4. "integrations": every outside service a module needs, such as a payment gateway, WhatsApp, maps, SMS or accounting software.
        5. "hours": honest hours of work for each role, for a small experienced team, with testing and project management.
           A ready component still needs hours for setup and testing.
        6. "minimum_prices": which kinds of solution in that list this one is. List all that fit; do not choose the cheapest.
        7. "unrealistic_features": what the business may want but cannot reliably be built, or that Turnkey cannot promise. Never put these in a module.
        8. "impacts": at most 5 likely effects, only where claims give enough information. Never promise a result or invent a figure.
        9. "demo": a clickable web page that shows the main solution with sample data: 3 to 6 screens and 1 to 3 workflows,
           detailed enough for a designer who sees nothing else.

        Write "title", "summary", needs, modules, "impacts" and "demo" for the owner of the business: simple and concrete.
        These parts must not hold ids, prices, hours of work, internal doubts, or names of programming tools.
        "title" and the names of modules must not hold the words database, API, backend, margin or cost: write "customer list",
        "connection with Tally" or "profit report".

        TEXT;

    /**
     * @param  Collection<int, ResearchClaim>  $claims
     * @param  Collection<int, TechnologyOpportunity>  $opportunities
     */
    public static function request(ResearchDossier $dossier, Collection $claims, Collection $opportunities, ActiveCatalogue $catalogue): AiRequest
    {
        return new AiRequest(
            self::TASK,
            self::VERSION,
            self::SYSTEM."\n".PromptData::RULES,
            implode("\n", [
                PromptData::business($dossier->business),
                PromptData::claims($claims),
                PromptData::tag('opportunities', self::opportunities($opportunities)),
                PromptData::tag('limits_of_the_research', $dossier->limitations),
                PromptData::tag('catalogue', self::catalogue($catalogue)),
                'Design the solution for this business.',
            ]),
            SolutionSchema::answer(),
            $dossier->business_id,
        );
    }

    /**
     * @param  Collection<int, TechnologyOpportunity>  $opportunities
     * @return list<array<string, mixed>>
     */
    private static function opportunities(Collection $opportunities): array
    {
        return $opportunities->values()->map(fn (TechnologyOpportunity $opportunity): array => [
            'id' => Reference::make('O', $opportunity->id),
            'category' => $opportunity->category->value,
            'title' => $opportunity->title,
            'description' => $opportunity->description,
            'rationale' => $opportunity->rationale,
            'impact' => $opportunity->impact,
            'kind' => $opportunity->kind->value,
            'confidence' => $opportunity->confidence->value,
        ])->all();
    }

    /** @return array<string, list<array<string, string|null>>> */
    private static function catalogue(ActiveCatalogue $catalogue): array
    {
        return [
            'services' => $catalogue->services->values()->map(fn (Service $service): array => [
                'id' => Reference::make('S', $service->id),
                'name' => $service->name,
                'description' => self::short($service->description),
            ])->all(),
            'components' => $catalogue->components->values()->map(fn (Component $component): array => [
                'id' => Reference::make('K', $component->id),
                'name' => $component->name,
                'readiness' => $component->readiness->getLabel(),
                'capabilities' => self::short($component->capabilities),
                'limitations' => self::short($component->limitations),
            ])->all(),
            'minimum_prices' => $catalogue->minimumPrices->values()->map(fn (MinimumPrice $price): array => [
                'id' => Reference::make('P', $price->id),
                'kind_of_solution' => $price->solution,
            ])->all(),
        ];
    }

    private static function short(?string $text): string
    {
        return Str::limit((string) $text, 500);
    }
}
