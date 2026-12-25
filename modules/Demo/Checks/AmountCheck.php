<?php

namespace Modules\Demo\Checks;

use DOMNode;
use Modules\Demo\Data\Finding;

/** Finds money that is written without a sign: numbers under "Amount" or beside "Revenue". */
class AmountCheck implements DemoCheck
{
    private const NAME = 'wording';

    private const COLUMN = '/^((total|bill|invoice|order|sale|net|gross|paid|due) (amount|value)|amounts?( (paid|due|pending|received))?|(\w+ )?fees?|(\w+ )?charges|mrp|rate|salary|rent|revenue|turnover|income|advance|deposit)$/iu';

    private const FIGURE = '/\b(amount|revenue|turnover|income|salary|rent|fees|billing|collections?|sales value|order value|outstanding)\b/iu';

    /** Smaller numbers are often a count. */
    private const LEAST = 100;

    public function run(DemoFile $file): array
    {
        return [...$this->columns($file), ...$this->figures($file)];
    }

    /** @return list<Finding> */
    private function columns(DemoFile $file): array
    {
        $findings = [];

        foreach ($file->find('//table') as $table) {
            foreach ($file->find('.//thead/tr/th', $table) as $place => $heading) {
                $name = trim($heading->textContent);
                $amounts = array_filter($file->find('.//tbody/tr/td['.($place + 1).']', $table), $this->isAmount(...));

                if (preg_match(self::COLUMN, $name) === 1 && $amounts !== []) {
                    $findings[] = Finding::critical(self::NAME, "The column \"{$name}\" shows amounts of money.", $file->partOf($table));
                }
            }
        }

        return $findings;
    }

    /** @return list<Finding> */
    private function figures(DemoFile $file): array
    {
        $findings = [];

        foreach ($file->find('//*[@class="figure"]') as $figure) {
            $label = trim($file->find('span', $figure)[0]->textContent ?? '');
            $value = $file->find('strong', $figure)[0] ?? null;

            if ($value !== null && preg_match(self::FIGURE, $label) === 1 && $this->isAmount($value)) {
                $findings[] = Finding::critical(self::NAME, "The figure \"{$label}\" shows an amount of money.", $file->partOf($figure));
            }
        }

        return $findings;
    }

    private function isAmount(DOMNode $node): bool
    {
        $text = str_replace(',', '', trim($node->textContent));

        return preg_match('/^\d+(\.\d{1,2})?$/', $text) === 1 && (float) $text >= self::LEAST;
    }
}
