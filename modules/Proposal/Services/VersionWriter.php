<?php

namespace Modules\Proposal\Services;

use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Data\ProposalInput;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalVersion;

/** The only place that makes a version or fills in its texts. */
class VersionWriter
{
    public function __construct(
        private readonly PortalPrices $prices,
        private readonly PortalText $text,
    ) {}

    /** Call it inside a transaction with the proposal locked. Without content it still has to be written. */
    public function add(Proposal $proposal, ProposalInput $input, ?ProposalContent $content): ProposalVersion
    {
        return $proposal->versions()->create([
            'version' => (int) $proposal->versions()->max('version') + 1,
            'solution_id' => $input->offer->solutionId,
            'demo_version_id' => $input->demoVersionId,
            'offer' => $input->offer->toArray(),
            'details' => $input->details,
            'essentials_price_paise' => $this->prices->essentials($input->offer),
            'plus_price_paise' => $this->prices->plus($input->offer),
            ...($content === null ? ['status' => VersionStatus::Writing] : $this->written($input, $content)),
        ]);
    }

    public function fill(ProposalVersion $version, ProposalContent $content): void
    {
        $version->update([...$this->written($version->input(), $content), 'failure_reason' => null]);
    }

    /** @return array<string, mixed> */
    private function written(ProposalInput $input, ProposalContent $content): array
    {
        return [
            'status' => VersionStatus::Waiting,
            'content' => $content->toArray(),
            'fields' => $this->text->fields($input->offer, $content),
        ];
    }
}
