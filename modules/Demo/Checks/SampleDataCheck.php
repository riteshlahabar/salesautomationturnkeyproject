<?php

namespace Modules\Demo\Checks;

use DOMElement;
use DOMNode;
use Modules\Demo\Data\Finding;

/** Everything made up says so, and the tables are complete. */
class SampleDataCheck implements DemoCheck
{
    public function run(DemoFile $file): array
    {
        return [...$this->labels($file), ...$this->tables($file)];
    }

    /** @return list<Finding> */
    private function labels(DemoFile $file): array
    {
        $findings = [];

        if (! $this->isLabelled($file, $file->find('/html/body/p[@class="sample-bar"]'))) {
            $findings[] = Finding::critical('labels', 'The page does not say that its data is a sample.');
        }

        foreach ($file->find('//*[@data-kind]') as $block) {
            /** @var DOMElement $block */
            if (! $this->isLabelled($file, $file->find('.//*[@data-label]', $block))) {
                $findings[] = Finding::critical('labels', "A block of the kind \"{$block->getAttribute('data-kind')}\" is not marked as sample or simulated.", $file->partOf($block));
            }
        }

        return $findings;
    }

    /** @param  list<DOMNode>  $labels */
    private function isLabelled(DemoFile $file, array $labels): bool
    {
        foreach ($labels as $label) {
            if (preg_match('/\b(sample|simulated)\b/i', $label->textContent) === 1 && ! $file->has('ancestor-or-self::*[@hidden][not(@data-screen)]', $label)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<Finding> */
    private function tables(DemoFile $file): array
    {
        $findings = [];

        foreach ($file->find('//table') as $table) {
            $part = $file->partOf($table);
            $rows = $file->find('.//tbody/tr', $table);
            $columns = count($file->find('.//thead/tr/th', $table));
            $texts = array_map(fn (DOMNode $row): string => trim($row->textContent), $rows);

            if ($rows === []) {
                $findings[] = Finding::critical('sample_data', 'A table has no rows.', $part);
            }

            foreach ($rows as $row) {
                if (count($file->find('td', $row)) !== $columns) {
                    $findings[] = Finding::critical('sample_data', 'A table row does not fit its headings.', $part);
                }
            }

            if ($texts !== array_unique($texts)) {
                $findings[] = Finding::warning('sample_data', 'A table has the same row twice.', $part);
            }

            if ($file->has('.//tbody/tr/td[not(normalize-space())]', $table)) {
                $findings[] = Finding::warning('sample_data', 'A table has empty cells.', $part);
            }
        }

        return $findings;
    }
}
