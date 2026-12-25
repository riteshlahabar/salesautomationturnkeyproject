<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Str;

/**
 * Names of a solution and its modules stand in the proposal as they are, and nobody can change them there.
 * So words that the proposal refuses, such as "database" or "margin", get a word that an owner knows.
 */
class ClientName
{
    /** Pattern => the word in its place. */
    private const array WORDS = [
        '/\bsource code\b/iu' => 'software',
        '/\b(?:software|system|technical) (?:architecture|design)\b/iu' => 'planning',
        '/\b(?:databases?|(?:db )?schemas?)\b/iu' => 'records',
        '/\b(?:back-?end|microservices?)\b/iu' => 'system',
        '/\bfront-?end\b/iu' => 'screens',
        '/\b(?:profit )?(?:margins?|mark-?ups?)\b/iu' => 'profit',
        '/\bcost price\b/iu' => 'purchase rate',
        '/\b(development|developer|labour|project|build(?:ing)?) costs?\b/iu' => '$1 expenses',
        '/\bcosts? (of|for) (?=(?:development|developing|building|delivery|labour)\b)/iu' => 'expenses $1 ',
        '/\b(?:apis?|endpoints?|webhooks?|sql|mysql|postgres(?:ql)?|laravel|filament|php)\b/iu' => '',
    ];

    public function __construct(private readonly ClientText $text) {}

    /** Can be empty when nothing is fit to be shown. */
    public function clean(string $name, int $limit): string
    {
        $name = $this->text->clean($name, $limit);
        $clean = (string) preg_replace(array_keys(self::WORDS), array_values(self::WORDS), $name);

        if ($clean === $name) {
            return $name;
        }

        // What a removed word leaves behind: empty brackets, double spaces, loose signs at the ends.
        $clean = (string) preg_replace(['/\(\s*\)/u', '/\s+/u'], ['', ' '], $clean);

        return Str::ucfirst(trim($clean, " \t-–:/&,"));
    }
}
