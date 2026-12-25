<?php

namespace Modules\Demo\Content;

/** Makes one block of a screen fit the page: equal rows, known statuses, usable choices, limited in size. */
class BlockTidy
{
    private const MOST_ITEMS = 12;

    private const MOST_COLUMNS = 6;

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>|null Null when nothing is left to show
     */
    public function tidy(array $block): ?array
    {
        $content = match ($block['kind']) {
            'figures' => ['items' => $this->each($block['items'], fn (array $item): array => [
                'label' => Text::line($item['label']),
                'value' => Text::line($item['value'], 30),
            ])],
            'chart' => $this->chart($block),
            'table' => $this->table($block),
            'cards' => [
                'items' => $this->each($block['items'], fn (array $item): array => [
                    'title' => Text::line($item['title']),
                    'text' => Text::line($item['text'], Text::SENTENCE),
                    'note' => Text::line($item['note']),
                ]),
                'action' => Text::line($block['action'], 30) ?: 'Choose',
            ],
            'form' => $this->form($block),
            'note' => ['text' => Text::line($block['text'], Text::SENTENCE)],
        };
        $isEmpty = in_array([], [$content['items'] ?? null, $content['bars'] ?? null, $content['columns'] ?? null, $content['fields'] ?? null], true);

        return $isEmpty ? null : ['kind' => $block['kind'], 'title' => Text::line($block['title']), ...$content];
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array{unit: string, bars: list<array{label: string, amount: int, percent: int}>}
     */
    private function chart(array $block): array
    {
        $highest = max([1, ...array_column($block['bars'], 'amount')]);

        return [
            'unit' => Text::line($block['unit'], 30),
            'bars' => $this->each($block['bars'], fn (array $bar): array => [
                'label' => Text::line($bar['label']),
                'amount' => max(0, $bar['amount']),
                'percent' => (int) round(100 * max(0, $bar['amount']) / $highest),
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array{columns: list<string>, statuses: list<string>, rows: list<array{cells: list<string>, status: string}>}
     */
    private function table(array $block): array
    {
        // The page adds its own status column, so one from the AI would show it twice.
        $columns = array_filter(
            array_map(fn (string $column): string => Text::line($column), $block['columns']),
            fn (string $column): bool => $column !== '' && ! Text::same($column, 'Status'),
        );
        $columns = array_slice($columns, 0, self::MOST_COLUMNS, true);
        $statuses = array_values(array_unique(array_filter($this->each($block['statuses'], fn (string $status): string => Text::line($status, 30)))));

        return [
            'columns' => array_values($columns),
            'statuses' => $statuses,
            'rows' => $this->each($block['rows'], fn (array $row): array => [
                'cells' => array_map(fn (int $place): string => Text::line($row['cells'][$place] ?? '', 120), array_keys($columns)),
                'status' => $this->status($row['status'], $statuses),
            ]),
        ];
    }

    /** @param  list<string>  $statuses */
    private function status(string $status, array $statuses): string
    {
        foreach ($statuses as $known) {
            if (Text::same($known, Text::line($status, 30))) {
                return $known;
            }
        }

        return $statuses[0] ?? '';
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function form(array $block): array
    {
        return [
            'button' => Text::line($block['button'], 30) ?: 'Send',
            'result' => Text::line($block['result'], Text::SENTENCE),
            'adds_to' => Text::line($block['adds_to']),
            'fields' => $this->each($block['fields'], function (array $field): array {
                $options = array_values(array_unique(array_filter($this->each($field['options'], fn (string $option): string => Text::line($option)))));

                return [
                    'label' => Text::line($field['label']),
                    'type' => $field['type'] === 'choice' && $options === [] ? 'text' : $field['type'],
                    'options' => $field['type'] === 'choice' ? $options : [],
                    'is_required' => $field['is_required'],
                ];
            }),
        ];
    }

    /**
     * @template TItem
     * @template TResult
     *
     * @param  list<TItem>  $items
     * @param  callable(TItem): TResult  $change
     * @return list<TResult>
     */
    private function each(array $items, callable $change): array
    {
        return array_map($change, array_slice($items, 0, self::MOST_ITEMS));
    }
}
