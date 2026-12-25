<?php

namespace Modules\Demo\Checks;

use Modules\Demo\Data\Finding;

/** The demo promises nothing: no results, support, free work or dates, and it never says that it is the real thing. */
class PromiseCheck implements DemoCheck
{
    private const NAME = 'promises';

    private const CRITICAL = [
        'guarantees something' => '/\bwe guarantee\b|\bguaranteed? (results?|returns?|growth|increase|profits?|sales|savings?|success)\b|\b100\s?(%|percent) (guaranteed?|safe|secure|accurate|uptime|error[- ]free)\b|\brisk[- ]free\b/iu',
        'promises a result in numbers' => '/\b(increas|grow|boost|rais|improv|reduc|cut|sav|lower)(e|es|s|ing|ting)?\b[^.]{0,40}\b\d+\s?(%|percent\b|times\b|x\b|hours?\b)|\b(double|triple)s? (your|the) (sales|profits?|orders|business|customers|income|revenue)\b|\b\d+\s?(%|percent) (more|less|fewer|faster|higher|lower) /iu',
        'promises support' => '/\b24\s?[x\/×]\s?7 (support|help|helpline|assistance)\b|\bround[- ]the[- ]clock support\b|\blifetime (support|updates?|access)\b|\b(no|zero) downtime\b|\b99(\.\d+)?\s?% uptime\b/iu',
        'offers something free' => '/\bfree (of charge|support|hosting|maintenance|updates?|domain|installation)\b|\b(no|without) (extra|additional|hidden) charges?\b/iu',
        'promises when it is ready' => '/\bgo(es)? live (in|within)\b|\b(website|app|software|system|platform|portal|solution)\b[^.]{0,30}\b(ready|delivered|built|running|live) (in|within) [^.]{0,10}\b(hours?|days?|weeks?|months?)\b/iu',
        'says that it is already real' => '/\b(is|are|now) live\b(?! music)|\balready (connected|in use|installed|live)\b|\breal[- ]time data\b|\bproduction[- ]ready\b|\blive (customer|order|stock|sales) data\b/iu',
    ];

    private const DOUBTFUL = '/\bguarante\w*|\bworld[- ]class\b|\b(no\.? ?1|number one|best|leading)\b[^.]{0,20}\bin (india|the world|the country|the city)\b/iu';

    public function run(DemoFile $file): array
    {
        $findings = [];

        foreach ($file->texts() as [$text, $node]) {
            $part = $file->partOf($node);
            $isCritical = false;

            foreach (self::CRITICAL as $problem => $pattern) {
                if (preg_match($pattern, $text, $match) === 1) {
                    $findings[] = Finding::critical(self::NAME, "The text {$problem}: \"{$match[0]}\".", $part);
                    $isCritical = true;
                }
            }

            if (! $isCritical && preg_match(self::DOUBTFUL, $text, $match) === 1) {
                $findings[] = Finding::warning(self::NAME, "Check this claim: \"{$match[0]}\".", $part);
            }
        }

        return array_values(array_unique($findings, SORT_REGULAR));
    }
}
