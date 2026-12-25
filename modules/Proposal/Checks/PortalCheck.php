<?php

namespace Modules\Proposal\Checks;

use Modules\Demo\Exceptions\DamagedDemoFile;
use Modules\Demo\Services\DemoFiles;
use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Enums\Section;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Services\BusinessDetails;
use Modules\Proposal\Services\PortalText;

/** Nothing is missing and the portal will take it. */
class PortalCheck implements ProposalCheck
{
    public function __construct(private readonly DemoFiles $demos) {}

    public function label(): string
    {
        return 'The proposal is complete and fits the portal';
    }

    public function problems(ProposalVersion $version, ProposalContent $content): array
    {
        return array_values(array_filter([
            ...$this->missing($content),
            ...$this->tooLong($version),
            $this->demoProblem($version),
        ]));
    }

    /** @return list<string> */
    private function missing(ProposalContent $content): array
    {
        $parts = [
            Section::Understanding->getLabel() => $content->in(Section::Understanding),
            Section::Opportunity->getLabel() => $content->in(Section::Opportunity),
            'Recommended solution' => $content->solution,
            'Benefits' => $content->benefits,
            'Timeline' => $content->timeline,
            'Next steps' => $content->nextSteps,
        ];

        return array_map(fn (string $part): string => "\"{$part}\" is empty.", array_keys(array_filter($parts, blank(...))));
    }

    /** @return list<string|null> */
    private function tooLong(ProposalVersion $version): array
    {
        $problems = [
            $this->length('The main text', $version->fields['personalized_message'], PortalText::MESSAGE_LIMIT),
            $this->length(Section::Opportunity->getLabel(), $version->fields['opportunity'], PortalText::FIELD_LIMIT),
        ];

        foreach ($version->fields['answers'] as $section => $text) {
            $problems[] = $this->length(Section::from($section)->getLabel(), $text, PortalText::FIELD_LIMIT);
        }

        foreach (BusinessDetails::FIELDS as $field => [, $label, $limit]) {
            $problems[] = $this->length($label, (string) $version->details[$field], $limit);
        }

        return $problems;
    }

    private function length(string $label, string $text, int $limit): ?string
    {
        $length = mb_strlen($text);

        return $length > $limit ? "\"{$label}\" has {$length} characters; the portal takes at most {$limit}." : null;
    }

    private function demoProblem(ProposalVersion $version): ?string
    {
        try {
            $this->demos->read($version->demoVersion);

            return null;
        } catch (DamagedDemoFile) {
            return 'The file of the demo is missing or was changed.';
        }
    }
}
