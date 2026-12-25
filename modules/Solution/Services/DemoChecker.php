<?php

namespace Modules\Solution\Services;

/** The part of the design that the Demo module builds from. Only text that a client may read. */
class DemoChecker
{
    public function __construct(private readonly ClientText $text) {}

    /**
     * @param  array<string, mixed>  $answer
     * @param  list<array<string, mixed>>  $mainModules  Checked modules, without the optional ones
     * @return array{title: string, summary: string, screens: list<array<string, mixed>>, workflows: list<array<string, mixed>>, simulated: list<string>}
     */
    public function check(array $answer, array $mainModules, string $title, string $summary): array
    {
        return [
            'title' => $this->text->clean($answer['title'], 200) ?: $title,
            'summary' => $this->text->clean($answer['summary']) ?: $summary,
            'screens' => $this->screens($answer['screens']) ?: $this->screensFromModules($mainModules),
            'workflows' => $this->workflows($answer['workflows']),
            'simulated' => $this->simulated($answer['simulated'], $mainModules),
        ];
    }

    /**
     * @param  list<array{name: string, purpose: string, elements: list<string>}>  $answer
     * @return list<array{name: string, purpose: string, elements: list<string>}>
     */
    private function screens(array $answer): array
    {
        $screens = array_map(fn (array $screen): array => [
            'name' => $this->text->clean($screen['name'], 100),
            'purpose' => $this->text->clean($screen['purpose'], 300),
            'elements' => $this->text->cleanAll($screen['elements'], 15),
        ], $answer);

        return array_slice(array_values(array_filter($screens, fn (array $screen): bool => $screen['name'] !== '')), 0, 8);
    }

    /**
     * @param  list<array<string, mixed>>  $modules
     * @return list<array{name: string, purpose: string, elements: list<string>}>
     */
    private function screensFromModules(array $modules): array
    {
        return array_map(fn (array $module): array => [
            'name' => $module['name'],
            'purpose' => $module['description'],
            'elements' => [],
        ], array_slice($modules, 0, 6));
    }

    /**
     * @param  list<array{name: string, steps: list<string>}>  $answer
     * @return list<array{name: string, steps: list<string>}>
     */
    private function workflows(array $answer): array
    {
        $workflows = array_map(fn (array $workflow): array => [
            'name' => $this->text->clean($workflow['name'], 100),
            'steps' => $this->text->cleanAll($workflow['steps'], 12),
        ], $answer);

        return array_slice(array_values(array_filter(
            $workflows,
            fn (array $workflow): bool => $workflow['name'] !== '' && $workflow['steps'] !== [],
        )), 0, 5);
    }

    /**
     * Outside services are never really connected in a demo, so they are always on the list.
     *
     * @param  list<string>  $answer
     * @param  list<array<string, mixed>>  $modules
     * @return list<string>
     */
    private function simulated(array $answer, array $modules): array
    {
        $integrations = array_merge(...array_map(
            fn (array $module): array => array_column($module['integrations'], 'name'),
            $modules,
        ));

        return $this->text->cleanAll([...$integrations, ...$answer], 30);
    }
}
