<?php

namespace Modules\Research\Prompts;

use Illuminate\Support\Collection;
use Modules\Ai\Data\AiRequest;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Research\Enums\Topic;
use Modules\Research\Models\ResearchClaim;

class AnalysisPrompt
{
    private const VERSION = 'analysis-v1';

    private const SYSTEM = <<<'TEXT'
        You study an Indian business for a software company that wants to know how the business works and what technology could help it.
        You get the details from an uploaded list and claims found on the business's website, if it has one that could be read.

        Give:
        1. "conclusions": what probably follows from the data. At most 20. Do not repeat a claim.
           - Topics with no claim yet matter most: business model, customers, how it earns, market position, size.
           - Topic "workflow": the likely daily steps with customers, staff, suppliers, dealers, stock, orders, payments,
             approvals, bookings, invoices, support and reports; only steps that fit this trade.
           - Topic "competitor": only when a claim with topic "competitor" exists. Never name a competitor from memory.
        2. "opportunities": at most 6 technology opportunities that truly fit, the strongest first. Zero is a good answer when nothing fits.
           "description" is what it would do, "rationale" is the gap or need it answers, "impact" is the likely effect on the
           business, without invented numbers.
        3. "conflicts": groups of claims that cannot all be true, with a short note.

        "basis" lists the ids that support the point. Leave it empty when it is only your general knowledge of the trade;
        the point is then marked as an assumption. Something the website does not mention may still exist: say "no sign of",
        not "does not have". With only the uploaded details, stay careful and keep confidence low.

        When an opportunity fits:

        TEXT;

    /** @param  Collection<int, ResearchClaim>  $claims */
    public static function request(Business $business, Collection $claims): AiRequest
    {
        $rules = array_map(fn (OpportunityCategory $case): string => "- {$case->value}: {$case->rule()}", OpportunityCategory::cases());

        return new AiRequest(
            'research',
            self::VERSION,
            self::SYSTEM.implode("\n", $rules)."\n\n".PromptData::RULES,
            PromptData::business($business)."\n".PromptData::claims($claims)."\nStudy this business.",
            Schema::object([
                'conclusions' => Schema::list(Schema::object([
                    'topic' => Schema::oneOf(Topic::cases()),
                    'statement' => Schema::text('One or two short sentences'),
                    'basis' => Schema::basis(),
                    'confidence' => Schema::confidence(),
                ])),
                'opportunities' => Schema::list(Schema::object([
                    'category' => Schema::oneOf(OpportunityCategory::cases()),
                    'title' => Schema::text('At most 10 words'),
                    'description' => Schema::text('At most 3 sentences'),
                    'rationale' => Schema::text('At most 3 sentences'),
                    'impact' => Schema::text('At most 2 sentences'),
                    'basis' => Schema::basis(),
                    'confidence' => Schema::confidence(),
                ])),
                'conflicts' => Schema::list(Schema::object([
                    'claims' => Schema::basis(),
                    'note' => Schema::text('One short sentence'),
                ])),
            ]),
            $business->id,
        );
    }
}
