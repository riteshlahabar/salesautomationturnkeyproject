<x-filament::section heading="Opportunities">
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th class="research-wide">Opportunity</th><th class="research-wide">Why</th><th class="research-wide">Impact</th><th>Kind</th><th>Based on</th></tr></thead>
            <tbody>
                @foreach ($opportunities as $opportunity)
                    <tr>
                        <td>
                            <strong>{{ $opportunity->title }}</strong>
                            <div class="research-small">{{ $opportunity->category->getLabel() }}</div>
                            {{ $opportunity->description }}
                        </td>
                        <td>{{ $opportunity->rationale }}</td>
                        <td>{{ $opportunity->impact }}</td>
                        <td>
                            <x-filament::badge :color="$opportunity->kind->getColor()">{{ $opportunity->kind->getLabel() }}</x-filament::badge>
                            <div class="research-small">Confidence: {{ $opportunity->confidence->getLabel() }}</div>
                        </td>
                        <td>@include('research::parts.basis', ['ids' => $opportunity->evidence_claim_ids, 'upload' => $opportunity->is_based_on_upload])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
