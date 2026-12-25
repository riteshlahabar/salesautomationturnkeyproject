<?php

namespace Modules\IntentScore\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\IntentScore\Data\EventPage;
use Modules\IntentScore\Data\PortalEvent;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use Modules\IntentScore\Repositories\EngagementEventRepository;
use Modules\IntentScore\Repositories\SentProposalRepository;
use Modules\Leads\Enums\BusinessStatus;

/** Saves a page of events together with the cursor: both are kept, or neither. */
class StoreEventPage
{
    public function __construct(
        private readonly EngagementEventRepository $events,
        private readonly SentProposalRepository $proposals,
        private readonly ReportProposalStep $step,
    ) {}

    /**
     * @param  string|null  $after  The cursor this page was asked with
     * @return int|null How many events were new; null when another run has read on in the meantime
     */
    public function handle(?string $after, EventPage $page): ?int
    {
        $proposals = $this->proposals->byExternalIds(array_values(array_unique(array_column($page->events, 'externalId'))));

        $saved = DB::transaction(function () use ($after, $page, $proposals): ?int {
            $feed = $this->events->lockedFeed();

            if ($feed->cursor !== $after) {
                return null;
            }

            $count = 0;
            $opened = [];

            foreach ($page->events as $event) {
                $proposal = $proposals->get($event->externalId);

                if ($proposal === null || ! $this->save($event, $proposal)) {
                    continue;
                }

                $count++;

                if ($event->type === EngagementEvent::PAGE_OPENED) {
                    $opened[$proposal->proposal_id] = $proposal->proposal_id;
                }
            }

            foreach ($opened as $proposalId) {
                $this->step->handle($proposalId, BusinessStatus::ProposalOpened);
            }

            $feed->update(['cursor' => $page->nextAfter]);

            return $count;
        });

        if ($saved !== null) {
            $this->logUnknown($page, $proposals->keys()->all());
        }

        return $saved;
    }

    private function save(PortalEvent $event, SentProposal $proposal): bool
    {
        $saved = $this->events->saveNew($event->id, [
            'sent_proposal_id' => $proposal->id,
            'version' => $this->versionSeen($event, $proposal),
            'type' => $event->type,
            'section' => $event->section,
            'label' => $event->label,
            'duration_ms' => $event->durationMs,
            'booking_name' => $event->bookingName,
            'booking_whatsapp' => $event->bookingWhatsapp,
            'booking_starts_at' => $event->bookingStartsAt,
            'occurred_at' => $event->occurredAt,
        ]);

        if ($saved === null) {
            return false;
        }

        $proposal->update(['newest_event_id' => $saved->id]);

        return true;
    }

    /** The newest version that was sent when it happened. Clocks differ a little, so before the first one counts as the first. */
    private function versionSeen(PortalEvent $event, SentProposal $proposal): ?int
    {
        $versions = $proposal->versions->sortBy('version');

        return ($versions->last(fn ($sent): bool => $sent->sent_at->lte($event->occurredAt)) ?? $versions->first())?->version;
    }

    /** @param  list<string>  $known */
    private function logUnknown(EventPage $page, array $known): void
    {
        $unknown = array_values(array_unique(array_diff(array_column($page->events, 'externalId'), $known)));

        if ($unknown !== []) {
            Log::warning('IntentScore: events of proposals that are not ours were left out.', ['external_ids' => array_slice($unknown, 0, 20), 'proposals' => count($unknown)]);
        }
    }
}
