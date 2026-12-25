<?php

namespace Modules\Demo\Checks;

use Modules\Demo\Data\Finding;

/** Rules a small screen needs, no empty places, and who the demo is for and from. How it looks needs a real browser. */
class LayoutCheck implements DemoCheck
{
    public function run(DemoFile $file): array
    {
        $findings = [];

        if (preg_match('/@media\s*\(max-width/', $file->style) !== 1) {
            $findings[] = Finding::critical('mobile', 'The style has no rules for small screens.');
        }

        foreach ($file->find('//table[not(ancestor::*[@class="scroll"])]') as $table) {
            $findings[] = Finding::critical('mobile', 'A table cannot be moved sideways on a small screen.', $file->partOf($table));
        }

        foreach ($file->find('//section[@data-screen!="start"][not(.//*[@data-kind])]') as $screen) {
            $findings[] = Finding::critical('screens', 'The screen is empty.', $file->partOf($screen));
        }

        foreach ($file->find('//*[self::h1 or self::h2 or self::h3 or self::p[@class="intro"] or self::th or self::label or self::button or self::option or self::li or self::strong][not(normalize-space())]') as $empty) {
            $findings[] = Finding::critical('screens', "A <{$empty->nodeName}> has no text.", $file->partOf($empty));
        }

        foreach (['business' => 'data-business', 'maker' => 'data-made-by'] as $who => $attribute) {
            if (! $file->has("//body//*[@{$attribute}][normalize-space()]")) {
                $findings[] = Finding::critical('branding', "The name of the {$who} is missing.");
            }
        }

        return $findings;
    }
}
