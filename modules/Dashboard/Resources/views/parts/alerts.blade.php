@use('Modules\Dashboard\Enums\AlertKind')
@use('Modules\Dashboard\Support\ProposalName')
@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Alerts">
    <div class="dash-text">
        @forelse ($alerts as $alert)
            <div class="dash-alert" wire:key="alert-{{ $alert->id }}">
                <x-filament::badge :color="$alert->is_read ? 'gray' : $alert->kind->color()">{{ $alert->kind->label() }}{{ $alert->is_read ? '' : ', new' }}</x-filament::badge>
                <span class="dash-grow">
                    <a href="{{ $links->engagement($alert->proposal_id) }}">{{ ProposalName::of($alert->sentProposal) }}</a>
                    @if ($alert->kind === AlertKind::MeetingBooked)
                        {{ $alert->meeting->booking_name ?? 'A client' }},
                        {{ $alert->meeting->booking_starts_at ? 'meeting on '.DisplayTime::format($alert->meeting->booking_starts_at) : 'meeting time not known' }}
                    @endif
                    <span class="dash-small">{{ DisplayTime::format($alert->created_at) }}</span>
                </span>
                @unless ($alert->is_read)
                    <x-filament::button size="xs" color="gray" wire:click="markAlertRead({{ $alert->id }})">Mark as read</x-filament::button>
                @endunless
            </div>
        @empty
            <p>No alerts yet. You get one when a client books a meeting or shows high interest.</p>
        @endforelse

        @if ($alerts->contains('is_read', false))
            <div><x-filament::button size="sm" wire:click="markAllAlertsRead({{ $alerts->max('id') }})">Mark all as read</x-filament::button></div>
        @endif
    </div>
</x-filament::section>
