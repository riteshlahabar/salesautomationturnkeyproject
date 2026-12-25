<?php

namespace Modules\Demo\Data;

use Modules\Demo\Enums\Severity;

final readonly class DemoReport
{
    /** @param  list<Finding>  $findings */
    public function __construct(public array $findings) {}

    public function isPublishable(): bool
    {
        return $this->critical() === [];
    }

    /** @return list<Finding> */
    public function critical(): array
    {
        return $this->with(Severity::Critical);
    }

    /** @return list<Finding> */
    public function warnings(): array
    {
        return $this->with(Severity::Warning);
    }

    /** @return list<Finding> */
    private function with(Severity $severity): array
    {
        return array_values(array_filter($this->findings, fn (Finding $finding): bool => $finding->severity === $severity));
    }
}
