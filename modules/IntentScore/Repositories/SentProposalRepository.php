<?php

namespace Modules\IntentScore\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\IntentScore\Data\Engagement;
use Modules\IntentScore\Data\PublishedProposal;
use Modules\IntentScore\Enums\IntentLevel;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\IntentScore\Models\SentVersion;
use Modules\Leads\Enums\BusinessStatus;

class SentProposalRepository
{
    /** The row is there before the portal knows the proposal, so no visit can ever be unknown. */
    public function forProposal(int $proposalId): SentProposal
    {
        return SentProposal::query()->createOrFirst(
            ['proposal_id' => $proposalId],
            ['external_id' => "proposal-{$proposalId}"],
        );
    }

    public function latestVersion(SentProposal $proposal): ?int
    {
        return SentVersion::query()->where('sent_proposal_id', $proposal->id)->max('version');
    }

    public function saveSending(SentProposal $proposal, int $version, PublishedProposal $published): void
    {
        DB::transaction(function () use ($proposal, $version, $published): void {
            $proposal->update([
                'portal_id' => $published->portalId,
                'reference' => $published->reference,
                'url' => $published->url,
                'failure_reason' => null,
            ]);

            // Sending the same version again keeps the first time: the client saw it from then on.
            SentVersion::query()->insertOrIgnore([
                'sent_proposal_id' => $proposal->id,
                'version' => $version,
                'sent_at' => now(),
            ]);
        });
    }

    /**
     * @param  list<string>  $externalIds
     * @return Collection<string, SentProposal> By external id, with the versions
     */
    public function byExternalIds(array $externalIds): Collection
    {
        return SentProposal::query()->with('versions')->whereIn('external_id', $externalIds)->get()->keyBy('external_id');
    }

    /** @return Collection<int, SentProposal> With events that are newer than their numbers */
    public function withOldNumbers(int $limit): Collection
    {
        return SentProposal::query()
            ->whereColumn('newest_event_id', '>', 'refreshed_event_id')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /** Does nothing when another run already saved numbers that are newer. */
    public function saveEngagement(SentProposal $proposal, Engagement $numbers): void
    {
        SentProposal::query()
            ->whereKey($proposal->id)
            ->where('refreshed_event_id', '<', $proposal->newest_event_id)
            ->first()
            ?->update([
                'intent_score' => $numbers->score,
                'intent_level' => $numbers->level,
                'visits' => $numbers->visits,
                'repeat_visits' => $numbers->repeatVisits,
                'active_seconds' => $numbers->activeSeconds,
                'section_seconds' => $numbers->sectionSeconds,
                'cta_clicks' => $numbers->ctaClicks,
                'bookings' => $numbers->bookings,
                'last_activity_at' => $numbers->lastActivityAt,
                'refreshed_event_id' => $proposal->newest_event_id,
            ]);
    }

    /** Leaves the numbers as they are until there is a new event. */
    public function stopRefreshing(SentProposal $proposal): void
    {
        $proposal->update(['refreshed_event_id' => $proposal->newest_event_id]);
    }

    /** One proposal that cannot be read then never keeps the others waiting in the next run. */
    public function moveToEnd(SentProposal $proposal): void
    {
        $proposal->touch();
    }

    /** @return list<int> */
    public function idsWithUntoldHighInterest(): array
    {
        return SentProposal::query()
            ->where('intent_level', IntentLevel::High)
            ->whereNull('high_interest_announced_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    /** Null when another run was first. Call it inside a transaction. */
    public function claimHighInterest(int $id): ?SentProposal
    {
        $isClaimed = SentProposal::query()->whereKey($id)->whereNull('high_interest_announced_at')
            ->update(['high_interest_announced_at' => now()]) === 1;

        return $isClaimed ? SentProposal::query()->find($id) : null;
    }

    /** @return list<int> Ids in the Proposal module of the proposals that reached this step */
    public function proposalIdsAt(BusinessStatus $status): array
    {
        $query = SentProposal::query();

        $reached = match ($status) {
            BusinessStatus::ProposalSent => $query->has('versions'),
            BusinessStatus::ProposalOpened => $query->whereRelation('events', 'type', EngagementEvent::PAGE_OPENED),
            BusinessStatus::HighInterest => $query->whereNotNull('high_interest_announced_at'),
            BusinessStatus::MeetingBooked => $query->whereRelation('events', 'type', EngagementEvent::MEETING_BOOKED),
            default => null,
        };

        return $reached?->pluck('proposal_id')->all() ?? [];
    }
}
