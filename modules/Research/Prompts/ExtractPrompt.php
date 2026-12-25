<?php

namespace Modules\Research\Prompts;

use Illuminate\Support\Collection;
use Modules\Ai\Data\AiRequest;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\Topic;
use Modules\Research\Models\ResearchSource;

class ExtractPrompt
{
    private const VERSION = 'extract-v1';

    private const SYSTEM = <<<'TEXT'
        You collect facts about an Indian business from pages of its own website.

        How to work:
        - Give one short statement for each fact, at most 40 facts, the most useful for understanding the business first.
        - Cover what the pages say about: profile, trade, places served, business model, products and services, customers,
          how it earns, market position, size, owner or manager roles, signs of growth, how customers contact, order, book,
          pay or log in, how work is done, and competitors it names itself.
        - "quote" is copied word for word from the page, 5 to 30 words, and must prove the statement by itself.
          It is checked by a program, so do not shorten, translate or correct it.
        - "page" is the id of the page the quote is on.
        - Leave out opinions, advertising phrases and anything that no quote proves.
        - When two pages disagree, give both facts.

        TEXT;

    /** @param  Collection<int, ResearchSource>  $sources  In reading order; the first is page P1 */
    public static function request(Business $business, Collection $sources): AiRequest
    {
        $pages = $sources->values()->map(fn (ResearchSource $source, int $index): array => [
            'page' => 'P'.($index + 1),
            'url' => $source->url,
            'title' => $source->title,
            'text' => $source->content,
        ])->all();

        return new AiRequest(
            'extract',
            self::VERSION,
            self::SYSTEM.PromptData::RULES,
            PromptData::business($business)."\n".PromptData::tag('website_pages', $pages)."\nCollect the facts.",
            Schema::object(['facts' => Schema::list(Schema::object([
                'topic' => Schema::oneOf(Topic::cases()),
                'statement' => Schema::text('One short sentence'),
                'page' => ['type' => 'string', 'enum' => ['P1', 'P2', 'P3', 'P4', 'P5']],
                'quote' => Schema::text('Copied word for word from that page'),
                'confidence' => Schema::confidence(),
            ]))]),
            $business->id,
        );
    }
}
