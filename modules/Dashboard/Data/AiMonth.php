<?php

namespace Modules\Dashboard\Data;

/** AI money of one month, in nano-USD (1,000,000,000 = 1 US dollar). */
final readonly class AiMonth
{
    /** From here on a person should do something. */
    private const int NEARLY_FULL = 90;

    /** @param  int|null  $limit  Null when none is set: then no AI calls are made */
    public function __construct(public int $spent, public ?int $limit) {}

    public function percent(): ?int
    {
        return $this->limit === null ? null : intdiv($this->spent * 100, $this->limit);
    }

    public function isNearlyFull(): bool
    {
        return $this->percent() >= self::NEARLY_FULL;
    }

    public static function dollars(int $nanoUsd): string
    {
        $cents = intdiv($nanoUsd, 10_000_000);

        return '$'.number_format(intdiv($cents, 100)).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
