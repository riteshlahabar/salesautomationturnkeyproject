<?php

namespace Modules\Leads\Matching;

/**
 * Finds matches in memory, so a file does not need a query for every row.
 */
final class MatchIndex
{
    /** Strongest first. */
    private const array CERTAIN = [
        'mobile' => ['mobile', 'Same mobile number as '],
        'website_domain' => ['website', 'Same website as '],
        'email' => ['email', 'Same email as '],
    ];

    /** @var array<string, array<string, Candidate>> */
    private array $exact = [];

    /** @var array<string, list<Candidate>> */
    private array $blocks = [];

    public function __construct(private readonly int $similarNameScore) {}

    public function add(Candidate $candidate): void
    {
        foreach (array_keys(self::CERTAIN) as $key) {
            $value = $candidate->values[$key] ?? null;

            if ($value !== null) {
                $this->exact[$key][$value] ??= $candidate;
            }
        }

        $this->blocks[$this->block($candidate->values)][] = $candidate;
    }

    /**
     * @param  array<string, string|null>  $values  mobile, email and the match keys
     */
    public function find(array $values): ?BusinessMatch
    {
        return $this->certain($values) ?? $this->similar($values);
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function certain(array $values): ?BusinessMatch
    {
        $first = null;
        $reasons = [];

        foreach (self::CERTAIN as $key => [$field, $message]) {
            $candidate = $this->exact[$key][$values[$key] ?? ''] ?? null;

            if ($candidate !== null) {
                $first ??= $candidate;
                $reasons[$field] = $message.$candidate->label().'.';
            }
        }

        return $first === null ? null : new BusinessMatch($first, true, $reasons);
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function similar(array $values): ?BusinessMatch
    {
        $best = null;
        $bestScore = $this->similarNameScore - 1;

        if (($values['name_key'] ?? '') === '') {
            return null;
        }

        foreach ($this->blocks[$this->block($values)] ?? [] as $candidate) {
            $score = BusinessName::score($values['name_key'], (string) $candidate->values['name_key']);

            if ($score > $bestScore) {
                $best = $candidate;
                $bestScore = $score;
            }

            if ($score === 100) {
                break;
            }
        }

        return $best === null ? null : new BusinessMatch($best, false, [
            'business_name' => 'Similar name in the same city as '.$best->label().'.',
        ]);
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function block(array $values): string
    {
        return ($values['city_key'] ?? '').'|'.($values['name_block'] ?? '');
    }
}
