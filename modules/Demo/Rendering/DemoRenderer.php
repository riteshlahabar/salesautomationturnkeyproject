<?php

namespace Modules\Demo\Rendering;

use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Facades\File;
use Modules\Demo\Content\ContentTidy;
use Modules\Demo\Content\Text;
use Modules\Demo\Design\Design;
use Modules\Demo\Design\Palette;

/**
 * Makes the one HTML file. All tags, styles and script are ours; the views print the AI's words only as escaped text.
 *
 * @phpstan-import-type Content from ContentTidy
 */
class DemoRenderer
{
    private const FOLDER = __DIR__.'/../Resources/page/';

    public function __construct(private readonly Factory $views) {}

    /** @param  Content  $content */
    public function render(string $businessName, array $content, Design $design): string
    {
        $style = $this->colours($design).$this->code('demo.css').$this->code('looks.css');
        $script = $this->code('demo.js');

        $html = $this->views->make('demo::page', [
            'business' => Text::line($businessName, 255),
            'madeBy' => config('demo.made_by'),
            'policy' => PagePolicy::inPage($style, $script),
            'style' => $style,
            'script' => $script,
            'welcome' => $content['welcome'],
            'simulated' => $content['simulated'],
            'screens' => $this->screens($content),
            'look' => $design->style,
        ])->render();

        return str_replace("\r\n", "\n", $html);
    }

    /**
     * @param  Content  $content
     * @return array<string, array<string, mixed>>
     */
    private function screens(array $content): array
    {
        $screens = $content['screens'];
        $tables = [];

        foreach ($screens as $id => $screen) {
            $screens[$id]['workflows'] = array_filter($content['workflows'], fn (array $workflow): bool => $workflow['screen'] === $id);

            foreach ($screen['blocks'] as $place => $block) {
                $screens[$id]['blocks'][$place]['id'] = "{$id}-".($place + 1);

                if ($block['kind'] === 'table') {
                    $tables[mb_strtolower($block['title'])] ??= ['id' => "{$id}-".($place + 1), 'screen' => $id];
                }
            }
        }

        foreach ($screens as $id => $screen) {
            foreach ($screen['blocks'] as $place => $block) {
                if ($block['kind'] === 'form') {
                    $screens[$id]['blocks'][$place]['table'] = $tables[mb_strtolower($block['adds_to'])] ?? null;
                }
            }
        }

        return $screens;
    }

    private function colours(Design $design): string
    {
        $colours = Palette::of($design->brand, $design->accent);

        return ':root{'.implode(';', array_map(fn (string $name, string $value): string => "--{$name}:{$value}", array_keys($colours), $colours))."}\n";
    }

    /** Browsers read every line end as "\n", so the hash must be made from that too. */
    private function code(string $file): string
    {
        return str_replace("\r\n", "\n", trim(File::get(self::FOLDER.$file)))."\n";
    }
}
