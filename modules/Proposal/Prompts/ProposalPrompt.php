<?php

namespace Modules\Proposal\Prompts;

use Illuminate\Support\Collection;
use Modules\Ai\Data\AiRequest;
use Modules\Leads\Models\Business;
use Modules\Proposal\Data\Offer;
use Modules\Proposal\Enums\Section;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Prompts\PromptData;
use Modules\Research\Prompts\Schema;

/** Prices are never sent: the AI cannot repeat or change what it does not know. */
class ProposalPrompt
{
    public const string TASK = 'proposal';

    private const string VERSION = 'proposal-v1';

    private const string SYSTEM = <<<'TEXT'
        You write the texts of a proposal from Turnkey, an Indian software company, to the owner of one business.
        You get claims from our research about the business, and the solution that was already decided. Speak to the owner as "you".
        Be warm, simple and concrete. Never criticise the business, and never say how we found something out.

        1. "statements": what we say about the business. Each one is a single sentence of at most 200 characters.
           "basis" lists the ids of the claims that say the same thing, or "U" for the uploaded details. Leave out what has no basis.
           A claim of the kind "inference" is not certain: write it as something we understood, not as a fact.
           Repeat a number only when the claim holds it.
           - understanding: what the business does and how it works. 2 to 4.
           - digital_check: how it can be found and reached online today. At most 4. Say "we found no", not "you do not have".
           - opportunity: what could go better for the business, and which need of the solution answers it. 2 to 4.
           - offer: what it offers. serve: who its customers are. value: what those customers value.
             goal: what the owner probably wants to reach. At most 2 of each.
        2. "solution": why this solution fits this business, in at most 3 sentences. The list of what is included is added by us.
        3. "benefits": 3 to 5 likely benefits, one sentence each. Use only the modules under "included" and the likely effects.
           Say "can" or "helps", never promise a result, and give no figures.
        4. "timeline": 3 to 5 steps of the work in their order, from agreeing the scope to going live, one sentence each.
           No dates, weeks or other durations: they are agreed later.
        5. "next_steps": 2 or 3 simple things the owner can do now, such as trying the demo and choosing a time for a meeting.

        Never write about prices, costs, discounts, hours of work, databases, APIs or other technical design, and never use ids in a text.
        The modules under "optional" are not included. Do not mention them.

        TEXT;

    /** @param  Collection<int, ResearchClaim>  $claims */
    public static function request(Business $business, Offer $offer, Collection $claims): AiRequest
    {
        return new AiRequest(
            self::TASK,
            self::VERSION,
            self::SYSTEM."\n".PromptData::RULES,
            implode("\n", [
                PromptData::business($business),
                PromptData::claims($claims),
                PromptData::tag('solution', [
                    'title' => $offer->title,
                    'summary' => $offer->summary,
                    'needs' => $offer->needs,
                    'included' => $offer->modules,
                    'optional' => array_column($offer->optionalModules, 'name'),
                    'likely_effects' => $offer->impacts,
                ]),
                'Write the texts of the proposal for this business.',
            ]),
            Schema::object([
                'statements' => Schema::list(Schema::object([
                    'section' => Schema::oneOf(Section::cases()),
                    'text' => Schema::text('One sentence, at most 200 characters'),
                    'basis' => Schema::basis(),
                ])),
                'solution' => Schema::text('At most 3 sentences'),
                'benefits' => Schema::list(Schema::text('One sentence')),
                'timeline' => Schema::list(Schema::text('One sentence, without a duration')),
                'next_steps' => Schema::list(Schema::text('One sentence')),
            ]),
            $business->id,
        );
    }
}
