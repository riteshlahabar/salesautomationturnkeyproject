<?php

namespace Modules\Research\Prompts;

use Illuminate\Support\Collection;
use Modules\Ai\Data\AiRequest;
use Modules\Leads\Models\Business;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\TechnologyOpportunity;

class ScorePrompt
{
    /** The parts the AI judges. Code works out the seventh, evidence confidence, and the total. */
    public const PARTS = [
        'technology_gap' => 'How much useful technology is missing. 0: well equipped. 100: a large gap that hurts daily work.',
        'business_potential' => 'How much the business could gain and grow. 0: very small or closing. 100: strong and growing.',
        'buying_signals' => 'Signs that it may invest soon: growth, new branches, hiring, new products, outdated systems. 0: none.',
        'project_value' => 'Likely size of the project it needs and can afford. 0: tiny. 100: a large custom system.',
        'competitive_gap' => 'How far it is behind competitors, from claims about competitors only. 0: not known or not behind.',
        'decision_maker' => 'How easily the person who decides can be reached. 0: nobody known. 100: owner known and direct contact.',
    ];

    private const VERSION = 'score-v1';

    private const SYSTEM = <<<'TEXT'
        You judge how promising a business is as a customer for custom software. A program works out the total from your parts.

        Give each part whole points from 0 to 100, a reason of one or two sentences, and in "basis" the ids that support it.
        - Judge only from the data. Assumptions are weak support. Without support give low points and an empty basis.
        - Use the whole range; 50 is not a safe answer for "unknown".

        Parts:

        TEXT;

    /**
     * @param  Collection<int, ResearchClaim>  $claims
     * @param  Collection<int, TechnologyOpportunity>  $opportunities
     */
    public static function request(Business $business, Collection $claims, Collection $opportunities): AiRequest
    {
        $parts = array_map(fn (string $name, string $rule): string => "- {$name}: {$rule}", array_keys(self::PARTS), self::PARTS);
        $part = Schema::object([
            'reason' => Schema::text('One or two short sentences'),
            'basis' => Schema::basis(),
            'points' => ['type' => 'integer', 'description' => 'From 0 to 100'],
        ]);

        return new AiRequest(
            'score',
            self::VERSION,
            self::SYSTEM.implode("\n", $parts)."\n\n".PromptData::RULES,
            implode("\n", [
                PromptData::business($business),
                PromptData::claims($claims),
                PromptData::tag('opportunities', $opportunities->map(fn (TechnologyOpportunity $opportunity): array => [
                    'category' => $opportunity->category->value,
                    'title' => $opportunity->title,
                    'rationale' => $opportunity->rationale,
                    'kind' => $opportunity->kind->value,
                    'confidence' => $opportunity->confidence->value,
                ])->values()->all()),
                'Judge this business.',
            ]),
            Schema::object(array_map(fn (): array => $part, self::PARTS)),
            $business->id,
        );
    }
}
