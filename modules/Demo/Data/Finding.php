<?php

namespace Modules\Demo\Data;

use Modules\Demo\Enums\Severity;

/** One defect found in a demo. */
final readonly class Finding
{
    /**
     * @param  string  $check  Which test found it, such as "wording"
     * @param  string|null  $part  The part to repair: "S1" a screen, "W1" a workflow, "F1" a simulated feature,
     *                             "start" the first page. Null when the AI cannot repair it.
     */
    public function __construct(
        public Severity $severity,
        public string $check,
        public string $message,
        public ?string $part = null,
    ) {}

    public static function critical(string $check, string $message, ?string $part = null): self
    {
        return new self(Severity::Critical, $check, $message, $part);
    }

    public static function warning(string $check, string $message, ?string $part = null): self
    {
        return new self(Severity::Warning, $check, $message, $part);
    }

    /** @return array{severity: string, check: string, message: string, part: string|null} */
    public function toArray(): array
    {
        return [
            'severity' => $this->severity->value,
            'check' => $this->check,
            'message' => $this->message,
            'part' => $this->part,
        ];
    }
}
