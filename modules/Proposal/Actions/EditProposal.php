<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Proposal\Data\ProposalContent;
use Modules\Proposal\Data\Statement;
use Modules\Proposal\Enums\Section;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Proposal\Services\ClientClaims;
use Modules\Proposal\Services\Freshness;
use Modules\Proposal\Services\StatementEvidence;
use Modules\Proposal\Services\VersionWriter;
use Modules\Shared\Exceptions\ActionRefused;

/** Changed texts are a new version that needs its own approval. Prices and scope cannot be changed here. */
class EditProposal
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly Freshness $freshness,
        private readonly ClientClaims $claims,
        private readonly StatementEvidence $evidence,
        private readonly VersionWriter $versions,
        private readonly AuditRecorder $audit,
    ) {}

    /**
     * @param  array{statements: array<array{section: string|Section, text: string, basis: list<string>}>, solution: string, benefits: list<string>, timeline: list<string>, next_steps: list<string>}  $texts
     *
     * @throws ActionRefused
     */
    public function handle(int $versionId, array $texts): ProposalVersion
    {
        return DB::transaction(function () use ($versionId, $texts): ProposalVersion {
            $old = $this->proposals->lockNewest($versionId);

            if ($old->content === null) {
                throw new ActionRefused('This version is not written yet.');
            }

            $change = $this->freshness->problem($old);

            if ($change !== null) {
                throw new ActionRefused("This version is out of date. {$change} Make a new version first.");
            }

            $content = $this->content($old->solution_id, $texts);
            $changed = array_filter($content->toArray(), fn (mixed $value, string $key): bool => $value !== $old->content[$key], ARRAY_FILTER_USE_BOTH);

            if ($changed === []) {
                throw new ActionRefused('Nothing was changed.');
            }

            $new = $this->versions->add($old->proposal, $old->input(), $content);
            $this->audit->change(
                AuditAction::Updated,
                $old->proposal,
                ['version' => $old->version, ...array_intersect_key($old->content, $changed)],
                ['version' => $new->version, ...$changed],
            );

            return $new;
        });
    }

    /** @param  array<string, mixed>  $texts */
    private function content(int $solutionId, array $texts): ProposalContent
    {
        $claims = $this->claims->forSolution($solutionId);
        $trim = fn (array $list): array => array_values(array_filter(array_map(trim(...), $list), filled(...)));

        return new ProposalContent(
            array_values(array_map(fn (array $row): Statement => $this->evidence->statement(
                $row['section'] instanceof Section ? $row['section'] : Section::from($row['section']),
                trim($row['text']),
                $row['basis'],
                $claims,
            ), $texts['statements'])),
            trim($texts['solution']),
            $trim($texts['benefits']),
            $trim($texts['timeline']),
            $trim($texts['next_steps']),
        );
    }
}
