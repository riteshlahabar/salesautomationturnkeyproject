<?php

namespace Modules\Research\Services;

use Modules\Research\Enums\Topic;
use Modules\Research\Web\ReadPage;

/** Facts that code can see on the pages without asking the AI. */
class WebsiteSignals
{
    private const SOCIAL = [
        'Facebook' => 'facebook.com',
        'Instagram' => 'instagram.com',
        'LinkedIn' => 'linkedin.com',
        'YouTube' => 'youtube.com',
        'X (Twitter)' => 'twitter.com',
        'X' => 'x.com',
    ];

    /**
     * @param  list<ReadPage>  $pages  At least the home page
     * @return list<array{page: int, topic: Topic, statement: string}> page is the position in $pages
     */
    public function facts(array $pages): array
    {
        $home = $pages[0];
        $facts = [
            [0, Topic::WebsiteQuality, str_starts_with($home->url, 'https://')
                ? 'The website opens over a secure (https) connection.'
                : 'The website opens without encryption (http).'],
            [0, Topic::MobileExperience, $home->isMadeForPhones
                ? 'The home page has the setting that adapts it to phone screens (viewport).'
                : 'The home page lacks the setting that adapts it to phone screens (viewport).'],
            ...$this->socialFacts($pages),
            $this->firstPage($pages, fn (ReadPage $page): bool => $page->hasForm, Topic::ContactChannel, 'The website has a form that visitors can fill in.'),
            $this->firstLink($pages, '~^(?:https?://(?:www\.)?(?:wa\.me|api\.whatsapp\.com)/|whatsapp:)~i', 'The website has a WhatsApp link.'),
            $this->firstLink($pages, '~^tel:~i', 'The website has a phone number that can be tapped to call.'),
            $this->firstLink($pages, '~^mailto:~i', 'The website has an email link.'),
        ];

        return array_map(
            fn (array $fact): array => ['page' => $fact[0], 'topic' => $fact[1], 'statement' => $fact[2]],
            array_values(array_filter($facts)),
        );
    }

    /**
     * @param  list<ReadPage>  $pages
     * @return list<array{int, Topic, string}>
     */
    private function socialFacts(array $pages): array
    {
        $facts = [];

        foreach (self::SOCIAL as $name => $domain) {
            $pattern = '~^https?://(?:[a-z-]+\.)?'.preg_quote($domain, '~').'/(?!share|sharer|intent|plugins|embed|watch)[^/?#]+~i';
            $facts[] = $this->firstPage(
                $pages,
                fn (ReadPage $page): bool => preg_grep($pattern, $page->links) !== [],
                Topic::SocialMedia,
                "The website links to a {$name} page.",
            );
        }

        return array_values(array_filter($facts));
    }

    /**
     * @param  list<ReadPage>  $pages
     * @return array{int, Topic, string}|null
     */
    private function firstLink(array $pages, string $pattern, string $statement): ?array
    {
        return $this->firstPage($pages, fn (ReadPage $page): bool => preg_grep($pattern, $page->links) !== [], Topic::ContactChannel, $statement);
    }

    /**
     * @param  list<ReadPage>  $pages
     * @param  callable(ReadPage): bool  $matches
     * @return array{int, Topic, string}|null
     */
    private function firstPage(array $pages, callable $matches, Topic $topic, string $statement): ?array
    {
        foreach ($pages as $position => $page) {
            if ($matches($page)) {
                return [$position, $topic, $statement];
            }
        }

        return null;
    }
}
