<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Ai\Contracts\AiClient;
use Modules\Audit\Services\AuditRecorder;
use Modules\Leads\Actions\ReportBusinessStep;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Prompts\ProposalPrompt;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Proposal\Services\AnswerTidy;
use Modules\Proposal\Services\ClientClaims;
use Modules\Proposal\Services\VersionWriter;

/** Asks the AI once for the texts of a version. A written or replaced version is never paid for. */
class WriteTexts
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly ProposalRepository $proposals,
        private readonly ClientClaims $claims,
        private readonly AnswerTidy $tidy,
        private readonly VersionWriter $versions,
        private readonly AuditRecorder $audit,
        private readonly ReportBusinessStep $step,
    ) {}

    public function handle(int $versionId): void
    {
        $version = ProposalVersion::query()->find($versionId);

        if ($version?->status !== VersionStatus::Writing || ! $this->proposals->isNewest($version)) {
            return;
        }

        $claims = $this->claims->forSolution($version->solution_id);
        $request = ProposalPrompt::request($version->proposal->business, $version->input()->offer, $claims);
        $answer = $this->ai->structured($request);
        $content = $this->tidy->tidy($answer->data, $claims, $version->details);

        DB::transaction(function () use ($version, $content, $answer): void {
            $this->versions->fill($version, $content);
            $this->audit->madeByAi($version, 'Proposal', $answer->usageId);
            $this->step->handle($version->proposal->business_id, BusinessStatus::ProposalReady);
        });
    }
}
