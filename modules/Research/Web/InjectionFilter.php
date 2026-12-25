<?php

namespace Modules\Research\Web;

/**
 * Takes out lines that talk to an AI instead of to customers. This is one extra layer only:
 * prompts also mark page text as data, quotes are checked, and code gives kinds and totals.
 */
class InjectionFilter
{
    private const PATTERNS = [
        '/\b(?:ignore|disregard|forget|override|bypass)\b.{0,40}\b(?:previous|prior|above|earlier|all|any|system|your)\b.{0,30}\b(?:instructions?|prompts?|rules?)\b/iu',
        '/\b(?:system prompt|prompt injection)\b/iu',
        '/\byou are (?:now )?(?:an? )?(?:ai|assistant|language model|llm|chatgpt|claude|gemini)\b/iu',
        '/\b(?:score|rate|rank|mark|grade)\b.{0,40}\b(?:this|our|the) (?:business|company|website|lead|opportunity)\b.{0,40}(?:\b100\b|\bhighest\b|\bmaximum\b|10\/10)/iu',
        '/\b(?:ai|language model|llm)s? (?:agents?|assistants?|models?|crawlers?|bots?)?\s*(?:reading|that reads?|processing|visiting) this\b/iu',
    ];

    public function clean(string $text): string
    {
        return implode("\n", array_filter(explode("\n", $text), fn (string $line): bool => ! $this->isSuspicious($line)));
    }

    private function isSuspicious(string $line): bool
    {
        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $line) === 1) {
                return true;
            }
        }

        return false;
    }
}
