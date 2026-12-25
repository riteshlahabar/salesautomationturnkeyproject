@use('Modules\Dashboard\Support\ProposalName')
@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Meetings from today">
    @if ($meetings->isEmpty())
        <p class="dash-text">No meeting is booked from today on.</p>
    @else
        <div class="dash-scroll">
            <table class="dash-table">
                <thead><tr><th>Time</th><th>Name</th><th>WhatsApp</th><th>Proposal</th></tr></thead>
                <tbody>
                    @foreach ($meetings as $meeting)
                        <tr>
                            <td>{{ DisplayTime::format($meeting->booking_starts_at) ?: 'Not known' }}</td>
                            <td>{{ $meeting->booking_name ?? '-' }}</td>
                            <td>{{ $meeting->booking_whatsapp ?? '-' }}</td>
                            <td><a href="{{ $links->engagement($meeting->sentProposal->proposal_id) }}">{{ ProposalName::of($meeting->sentProposal) }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
