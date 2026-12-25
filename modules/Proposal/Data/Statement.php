<?php

namespace Modules\Proposal\Data;

use Modules\Proposal\Enums\Section;

/** Something the proposal says about the business, with the research it rests on. */
final readonly class Statement
{
    /**
     * @param  list<int>  $claimIds
     * @param  bool  $isFact  Every claim was seen on a page we read, and it is not our own view. The rest is shown as our own understanding
     */
    public function __construct(
        public Section $section,
        public string $text,
        public array $claimIds,
        public bool $isFromUpload,
        public bool $isFact,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(Section::from($data['section']), $data['text'], $data['claim_ids'], $data['is_from_upload'], $data['is_fact']);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'section' => $this->section->value,
            'text' => $this->text,
            'claim_ids' => $this->claimIds,
            'is_from_upload' => $this->isFromUpload,
            'is_fact' => $this->isFact,
        ];
    }

    /** @return list<string> As the AI and the form write it: "C12", or "U" for the uploaded details */
    public function basis(): array
    {
        return [...array_map(fn (int $id): string => "C{$id}", $this->claimIds), ...($this->isFromUpload ? ['U'] : [])];
    }
}
