<?php

namespace Modules\Demo\Content;

/** The part a finding is about, in words a person knows: "S2" becomes "Orders". */
class PartName
{
    /** @param  array<string, mixed>  $content  The content of the version that was tested */
    public static function of(?string $part, array $content): string
    {
        return match (true) {
            $part === null => 'Whole page',
            $part === SpecParts::START => 'First page',
            isset($content['screens'][$part]) => 'Screen '.$content['screens'][$part]['menu'],
            isset($content['workflows'][$part]) => 'Workflow '.$content['workflows'][$part]['title'],
            isset($content['simulated'][$part]) => 'Simulated features',
            default => "Missing part {$part}",
        };
    }
}
