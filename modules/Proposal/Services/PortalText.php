<?php

namespace Modules\Proposal\Services;

use Modules\Proposal\Data\Offer;
use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Data\Statement;
use Modules\Proposal\Enums\Section;
use Modules\Shared\Support\Money;

/**
 * Puts a proposal into the text fields of the portal, which shows them as plain text with line breaks.
 * Prices, scope and the words about them are written here by code, never by the AI.
 */
class PortalText
{
    /** The most characters the portal takes in each field. */
    public const int MESSAGE_LIMIT = 5000;

    public const int FIELD_LIMIT = 1000;

    public const string PRICE_NOTE = 'These prices are indicative and subject to final scope.';

    public const string UNDERSTANDING = 'As we understand it:';

    private const int DESCRIPTION_LIMIT = 220;

    public function __construct(
        private readonly PortalPrices $prices,
        private readonly ConfidentialText $confidential,
    ) {}

    /** @return array{personalized_message: string, opportunity: string, answers: array<string, string>} */
    public function fields(Offer $offer, ProposalContent $content): array
    {
        $message = $this->message($offer, $content, withDescriptions: true);

        return [
            'personalized_message' => mb_strlen($message) <= self::MESSAGE_LIMIT
                ? $message
                : $this->message($offer, $content, withDescriptions: false),
            'opportunity' => $this->statements($content->in(Section::Opportunity)),
            'answers' => array_filter(array_combine(
                array_column(Section::ANSWERS, 'value'),
                array_map(fn (Section $section): string => $this->statements($content->in($section)), Section::ANSWERS),
            ), filled(...)),
        ];
    }

    private function message(Offer $offer, ProposalContent $content, bool $withDescriptions): string
    {
        $module = fn (array $module): string => $this->module($module, $withDescriptions);

        $blocks = [
            '' => $this->statements($content->in(Section::Understanding)),
            'Your digital presence today' => $this->statements($content->in(Section::DigitalCheck)),
            "What we recommend: {$offer->title}" => $content->solution,
            'What is included' => $this->points(array_map($module, $offer->modules)),
            'What you can gain' => $this->points($content->benefits),
            'How the work goes' => $this->steps($content->timeline),
            'Optional extras, not included in the main price' => $this->points(array_map(
                fn (array $extra): string => $module($extra).' ('.Money::format($extra['price_paise']).')',
                $offer->optionalModules,
            )),
            'Indicative investment' => $this->investment($offer),
            'Next steps' => $this->steps($content->nextSteps),
        ];
        $filled = array_filter($blocks, filled(...));

        return implode("\n\n", array_map(
            fn (string $heading, string $text): string => $heading === '' ? $text : "{$heading}\n{$text}",
            array_keys($filled),
            $filled,
        ));
    }

    private function investment(Offer $offer): string
    {
        $lines = [Money::format($this->prices->essentials($offer)).' for everything under "What is included".'];

        if ($offer->optionalModules !== []) {
            $lines[] = Money::format($this->prices->plus($offer)).' with all optional extras.';
        }

        return implode("\n", [...$lines, self::PRICE_NOTE]);
    }

    /** @param  array{name: string, description: string}  $module */
    private function module(array $module, bool $withDescription): string
    {
        $description = $withDescription ? $this->confidential->clean($module['description'], self::DESCRIPTION_LIMIT) : '';

        return $description === '' ? $module['name'] : "{$module['name']}: {$description}";
    }

    /** @param  list<Statement>  $statements  Facts come first; the rest is clearly marked as our own understanding */
    private function statements(array $statements): string
    {
        [$facts, $others] = collect($statements)->partition(fn (Statement $statement): bool => $statement->isFact);
        $facts = $facts->pluck('text')->implode("\n");
        $others = $others->pluck('text');

        return trim($facts."\n".match ($others->count()) {
            0 => '',
            1 => self::UNDERSTANDING.' '.$others->first(),
            default => self::UNDERSTANDING."\n".$this->points($others->all()),
        });
    }

    /** @param  array<int, string>  $texts */
    private function points(array $texts): string
    {
        return implode("\n", array_map(fn (string $text): string => "- {$text}", $texts));
    }

    /** @param  list<string>  $texts */
    private function steps(array $texts): string
    {
        return implode("\n", array_map(fn (int $place, string $text): string => ($place + 1).". {$text}", array_keys($texts), $texts));
    }
}
