<?php

namespace Modules\Proposal\Services;

use Modules\Solution\Services\ClientText;

/** Finds what a client must never read: our cost, margin, hours, minimum price, and how it is built. */
class ConfidentialText
{
    private const string INTERNAL = '/\b(?:margins?|mark-?ups?|cost price|databases?|db schema|schemas?|apis?|endpoints?|webhooks?|source code|back-?end|front-?end|microservices?|(?:software|system|technical) (?:architecture|design)|sql|mysql|postgres(?:ql)?|laravel|filament|php)\b|\b(?:development|developer|labour|project|build(?:ing)?) costs?\b|\bcosts? (?:of|for) (?:development|developing|building|delivery|labour)\b/iu';

    private const string EFFORT = '/\b\d+(?:\.\d+)?\s*(?:man|person|working|developer|development)?[- ]?(?:hours?|hrs?)\s+(?:of\s+)?(?:work|effort|coding|development|design|testing)\b|\b(?:developer|development|man|person)[- ](?:hours?|days?|months?)\b/iu';

    public function __construct(private readonly ClientText $text) {}

    /** The first sentence that must not be sent, or null. */
    public function firstIn(string $text): ?string
    {
        foreach (preg_split('/(?<=[.!?])(?<!\bRs\.)\s+|\R+/iu', trim($text)) ?: [] as $sentence) {
            if (trim($sentence) !== '' && $this->isConfidential($sentence)) {
                return $sentence;
            }
        }

        return null;
    }

    /** Takes such sentences out. Can be empty when nothing is fit to be shown. */
    public function clean(string $text, int $limit): string
    {
        $clean = $this->text->clean($text, $limit);

        while (($sentence = $this->firstIn($clean)) !== null) {
            $clean = trim((string) preg_replace('/\s+/u', ' ', str_replace($sentence, '', $clean)));
        }

        return $clean;
    }

    private function isConfidential(string $sentence): bool
    {
        return preg_match(self::INTERNAL, $sentence) === 1
            || preg_match(self::EFFORT, $sentence) === 1
            || $this->text->clean($sentence, mb_strlen($sentence) + 1) === '';
    }
}
