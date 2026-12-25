<x-filament::section heading="Score">
    <div class="research-text">
        <p><strong>{{ $score->total }} of 100, {{ $score->category->getLabel() }}.</strong> Confidence: {{ $score->confidence->getLabel() }}.</p>
        <p>{{ $score->explanation }}</p>
        <p><strong>Next step:</strong> {{ $score->next_action }}</p>
    </div>
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th>Part</th><th>Points</th><th>Weight</th><th class="research-wide">Reason</th><th>Based on</th></tr></thead>
            <tbody>
                @foreach ($score->dimensions as $part)
                    <tr>
                        <td>{{ ucfirst(str_replace('_', ' ', $part['name'])) }}</td>
                        <td>{{ $part['points'] }}/100</td>
                        <td>{{ $part['weight'] }}%</td>
                        <td>
                            {{ $part['reason'] }}
                            @unless ($part['is_supported']) <div class="research-small">No evidence, so the points are limited.</div> @endunless
                        </td>
                        <td>@include('research::parts.basis', ['ids' => $part['evidence_claim_ids'], 'upload' => $part['is_based_on_upload']])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
