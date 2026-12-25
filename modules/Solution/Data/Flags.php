<?php

namespace Modules\Solution\Data;

use Modules\Solution\Enums\FlagKind;

/** Collects what a person should know about a design. Internal. */
final class Flags
{
    /** @var list<array{kind: string, text: string}> */
    private array $items = [];

    public function add(FlagKind $kind, string $text): void
    {
        $item = ['kind' => $kind->value, 'text' => $text];

        if (! in_array($item, $this->items, true)) {
            $this->items[] = $item;
        }
    }

    /** @return list<array{kind: string, text: string}> */
    public function all(): array
    {
        return $this->items;
    }
}
