<?php

namespace Modules\IntentScore\Services;

use Modules\IntentScore\Data\Engagement;
use Modules\IntentScore\Data\PublishedProposal;
use Modules\IntentScore\Enums\IntentLevel;
use Modules\IntentScore\Exceptions\PortalInvalidAnswer;

/** Reads the answers about one proposal. Nothing is guessed: a wrong or missing value refuses the answer. */
class ProposalAnswer
{
    private const int LARGEST_NUMBER = 2_147_483_647;

    private const int MOST_SECTIONS = 50;

    public function __construct(
        private readonly VisitorText $text,
        private readonly PortalTime $time,
    ) {}

    /** @param  array<mixed>  $answer */
    public function published(array $answer, string $externalId): PublishedProposal
    {
        $data = $this->data($answer, $externalId);
        $reference = $this->text->clean($data['reference'] ?? null, 50);

        if (! is_int($data['id'] ?? null) || $data['id'] < 1 || $reference === null) {
            throw $this->unreadable();
        }

        return new PublishedProposal($data['id'], $reference, $this->link($data['url'] ?? null));
    }

    /** @param  array<mixed>  $answer */
    public function engagement(array $answer, string $externalId): Engagement
    {
        $data = $this->data($answer, $externalId);
        $level = is_string($data['intent_level'] ?? null) ? IntentLevel::tryFrom($data['intent_level']) : null;

        if ($level === null || ! is_array($data['section_seconds'] ?? null) || ! is_array($data['bookings'] ?? null)) {
            throw $this->unreadable();
        }

        return new Engagement(
            $this->number($data['intent_score'] ?? null),
            $level,
            $this->number($data['visits'] ?? null),
            $this->number($data['repeat_visits'] ?? null),
            $this->number($data['active_seconds'] ?? null),
            $this->sections($data['section_seconds']),
            $this->number($data['cta_clicks'] ?? null),
            count($data['bookings']),
            $this->time->read($data['last_activity_at'] ?? null),
        );
    }

    /**
     * @param  array<mixed>  $answer
     * @return array<mixed>
     */
    private function data(array $answer, string $externalId): array
    {
        $data = $answer['data'] ?? null;

        // An answer about another proposal would give a client the link of someone else.
        return is_array($data) && ($data['external_id'] ?? null) === $externalId ? $data : throw $this->unreadable();
    }

    private function link(mixed $url): string
    {
        $isLink = is_string($url)
            && strlen($url) <= 1000
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true);

        return $isLink ? $url : throw $this->unreadable();
    }

    private function number(mixed $value): int
    {
        return is_int($value) && $value >= 0 && $value <= self::LARGEST_NUMBER ? $value : throw $this->unreadable();
    }

    /**
     * @param  array<mixed>  $sections
     * @return array<string, int>
     */
    private function sections(array $sections): array
    {
        $seconds = [];

        foreach (array_slice($sections, 0, self::MOST_SECTIONS, true) as $section => $value) {
            $name = $this->text->clean((string) $section, 60);

            if ($name !== null) {
                $seconds[$name] = $this->number($value);
            }
        }

        return $seconds;
    }

    private function unreadable(): PortalInvalidAnswer
    {
        return new PortalInvalidAnswer('The IntentScore portal sent an answer about the proposal that cannot be read.');
    }
}
