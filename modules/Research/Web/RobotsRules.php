<?php

namespace Modules\Research\Web;

/** Reads a robots.txt file as described in RFC 9309. */
class RobotsRules
{
    /** @var list<array{allow: bool, pattern: string}> */
    private readonly array $rules;

    public function __construct(string $file, string $botName)
    {
        $groups = $this->groups($file);
        $this->rules = $groups[strtolower($botName)] ?? $groups['*'] ?? [];
    }

    /** The longest matching rule wins; "allow" wins when both are equally long. */
    public function allows(string $path): bool
    {
        $isAllowed = true;
        $longest = -1;

        foreach ($this->rules as $rule) {
            $length = strlen($rule['pattern']);

            if ($length >= $longest && $this->matches($rule['pattern'], $path) && ($length > $longest || $rule['allow'])) {
                $isAllowed = $rule['allow'];
                $longest = $length;
            }
        }

        return $isAllowed;
    }

    private function matches(string $pattern, string $path): bool
    {
        $regex = str_replace('\*', '.*', preg_quote(preg_replace('/\*+/', '*', $pattern), '~'));
        $regex = str_ends_with($regex, '\$') ? substr($regex, 0, -2).'$' : $regex;

        // A pattern too heavy to check counts as a match.
        return @preg_match("~^{$regex}~s", $path) !== 0;
    }

    /** @return array<string, list<array{allow: bool, pattern: string}>> */
    private function groups(string $file): array
    {
        $groups = [];
        $agents = [];
        $isReadingAgents = false;

        foreach (preg_split('/\R/', preg_replace('/^\xEF\xBB\xBF/', '', $file)) ?: [] as $line) {
            [$name, $value] = array_map('trim', explode(':', explode('#', $line, 2)[0], 2)) + [1 => ''];
            $name = strtolower($name);

            if ($name === 'user-agent') {
                $agents = $isReadingAgents ? $agents : [];
                $agents[] = strtolower(explode('/', $value)[0]);
                $groups[end($agents)] ??= [];
                $isReadingAgents = true;
            } elseif (in_array($name, ['allow', 'disallow'], true)) {
                $isReadingAgents = false;

                foreach ($value === '' ? [] : $agents as $agent) {
                    $groups[$agent][] = ['allow' => $name === 'allow', 'pattern' => $value];
                }
            }
        }

        return $groups;
    }
}
