@use('Modules\Dashboard\Support\ProposalName')
@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Latest visits">
    @if ($visits->isEmpty())
        <p class="dash-text">No proposal was visited yet.</p>
    @else
        <div class="dash-scroll">
            <table class="dash-table">
                <thead><tr><th>Proposal</th><th>Last seen</th><th>Visits</th><th>Score</th></tr></thead>
                <tbody>
                    @foreach ($visits as $proposal)
                        <tr>
                            <td><a href="{{ $links->engagement($proposal->proposal_id) }}">{{ ProposalName::of($proposal) }}</a></td>
                            <td>{{ DisplayTime::format($proposal->last_activity_at) }}</td>
                            <td>{{ number_format($proposal->visits) }}</td>
                            <td>{{ $proposal->intent_score }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
