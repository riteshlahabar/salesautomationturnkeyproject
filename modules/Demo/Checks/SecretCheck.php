<?php

namespace Modules\Demo\Checks;

use Modules\Demo\Data\Finding;

/** No keys, passwords or internal addresses anywhere in the file, seen or unseen. The match is never repeated in the report. */
class SecretCheck implements DemoCheck
{
    private const PATTERNS = [
        'a secret key' => '/\bsk-[a-z0-9_-]{12,}|\bAKIA[0-9A-Z]{16}\b|\bAIza[\w-]{30,}|\bgh[pousr]_\w{30,}|\bxox[abprs]-[\w-]{10,}|-----BEGIN|\beyJ[\w-]{10,}\.[\w-]{10,}\.|\bbase64:[a-z0-9+\/]{40,}/i',
        'a password or token' => '/\b(password|passwd|pwd|secret|token|api[_-]?key|bearer)\b\s*[:=]\s*\S{4,}|\bBearer\s+[\w.-]{16,}/i',
        'an internal address' => '/\blocalhost\b|(?<![\d.])(?:\d{1,3}\.){3}\d{1,3}(?![\d.])|\b[\w-]+\.(local|internal)\b/i',
        'a path on a server' => '#/var/www|/home/\w+|/etc/\w+|\b[a-z]:\\\\#i',
    ];

    public function run(DemoFile $file): array
    {
        $findings = [];

        foreach (self::PATTERNS as $problem => $pattern) {
            foreach ($file->find('//text()[normalize-space()] | //@*[name()!="content"]') as $text) {
                if (preg_match($pattern, (string) $text->nodeValue) === 1) {
                    $findings[] = Finding::critical('secrets', "The page holds {$problem}.", $file->partOf($text));
                }
            }

            if (preg_match($pattern, $file->script) === 1 || preg_match($pattern, $file->style) === 1) {
                $findings[] = Finding::critical('secrets', "The style or script holds {$problem}.");
            }
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (is_string($host) && stripos($file->html, $host) !== false) {
            $findings[] = Finding::critical('secrets', 'The page holds the address of this app.');
        }

        return array_values(array_unique($findings, SORT_REGULAR));
    }
}
