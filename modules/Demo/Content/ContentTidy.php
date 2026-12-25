<?php

namespace Modules\Demo\Content;

use Modules\Demo\Data\DemoSpec;

/**
 * Puts an answer of the AI in the form the page is built from: known parts only, sorted by id, limited in size.
 *
 * @phpstan-type Content array{
 *     theme: string,
 *     welcome: string,
 *     screens: array<string, array{menu: string, heading: string, intro: string, blocks: list<array<string, mixed>>}>,
 *     workflows: array<string, array{screen: string, title: string, steps: list<array{title: string, text: string, result: string}>}>,
 *     simulated: array<string, string>
 * }
 */
class ContentTidy
{
    private const MOST_BLOCKS = 6;

    private const MOST_STEPS = 10;

    public function __construct(private readonly BlockTidy $blocks) {}

    /**
     * @param  array<string, mixed>  $answer
     * @return Content
     */
    public function tidy(array $answer, DemoSpec $spec): array
    {
        $screens = array_map($this->screen(...), $this->byId($answer['screens'], SpecParts::screens($spec)));
        $workflows = $this->byId($answer['workflows'], SpecParts::workflows($spec));

        return [
            'theme' => $answer['theme'],
            'welcome' => Text::line($answer['welcome'], Text::SENTENCE),
            'screens' => $screens,
            'workflows' => array_map(fn (array $workflow): array => $this->workflow($workflow, $spec), $workflows),
            'simulated' => array_map(
                fn (array $feature): string => Text::line($feature['text'], Text::SENTENCE),
                $this->byId($answer['simulated'], SpecParts::features($spec)),
            ),
        ];
    }

    /**
     * Takes only the named parts from the repaired content, so a repair cannot change anything else.
     *
     * @param  Content  $content
     * @param  Content  $repaired
     * @param  list<string>  $parts
     * @return Content
     */
    public function merge(array $content, array $repaired, array $parts): array
    {
        if (in_array(SpecParts::START, $parts, true) && $repaired['welcome'] !== '') {
            $content['welcome'] = $repaired['welcome'];
        }

        foreach (['screens', 'workflows', 'simulated'] as $list) {
            $changed = array_intersect_key($repaired[$list], array_flip($parts));
            $content[$list] = [...$content[$list], ...$changed];
            uksort($content[$list], strnatcmp(...));
        }

        return $content;
    }

    /**
     * The first item of each known id, in the order of the design.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $known
     * @return array<string, array<string, mixed>>
     */
    private function byId(array $items, array $known): array
    {
        $found = [];

        foreach ($items as $item) {
            $found[mb_strtoupper(trim($item['id']))] ??= $item;
        }

        $found = array_intersect_key($found, $known);
        uksort($found, strnatcmp(...));

        return $found;
    }

    /**
     * @param  array<string, mixed>  $screen
     * @return array{menu: string, heading: string, intro: string, blocks: list<array<string, mixed>>}
     */
    private function screen(array $screen): array
    {
        $blocks = array_map($this->blocks->tidy(...), array_slice($screen['blocks'], 0, self::MOST_BLOCKS));

        return [
            'menu' => Text::line($screen['menu'], 30),
            'heading' => Text::line($screen['heading']),
            'intro' => Text::line($screen['intro'], Text::SENTENCE),
            'blocks' => array_values(array_filter($blocks)),
        ];
    }

    /**
     * @param  array<string, mixed>  $workflow
     * @return array{screen: string, title: string, steps: list<array{title: string, text: string, result: string}>}
     */
    private function workflow(array $workflow, DemoSpec $spec): array
    {
        $screens = SpecParts::screens($spec);
        $screen = mb_strtoupper(trim($workflow['screen']));

        return [
            'screen' => isset($screens[$screen]) ? $screen : array_key_first($screens),
            'title' => Text::line($workflow['title']),
            'steps' => array_map(fn (array $step): array => [
                'title' => Text::line($step['title']),
                'text' => Text::line($step['text'], Text::SENTENCE),
                'result' => Text::line($step['result'], Text::SENTENCE),
            ], array_slice($workflow['steps'], 0, self::MOST_STEPS)),
        ];
    }
}
