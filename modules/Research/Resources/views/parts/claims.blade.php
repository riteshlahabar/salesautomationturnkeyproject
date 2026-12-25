<x-filament::section heading="Claims" description="Verified fact: found on a page we read. Inference: drawn from other claims. Assumption: not supported by anything we have.">
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th>#</th><th>Topic</th><th class="research-wide">Claim</th><th>Kind</th><th class="research-wide">Based on</th></tr></thead>
            <tbody>
                @foreach ($claims as $claim)
                    <tr>
                        <td>{{ $numbers[$claim->id] }}</td>
                        <td>{{ $claim->topic->getLabel() }}<div class="research-small">{{ $claim->section->getLabel() }}</div></td>
                        <td>
                            {{ $claim->statement }}
                            @if ($claim->is_conflicting) <x-filament::badge color="danger" class="research-badge">Conflicting</x-filament::badge> @endif
                            @if ($claim->downgrade_reason) <div class="research-small">{{ $claim->downgrade_reason }}</div> @endif
                        </td>
                        <td>
                            <x-filament::badge :color="$claim->kind->getColor()">{{ $claim->kind->getLabel() }}</x-filament::badge>
                            <div class="research-small">Confidence: {{ $claim->confidence->getLabel() }}</div>
                        </td>
                        <td>
                            @if ($source = $sources->get($claim->source_id))
                                @include('research::parts.link', ['url' => $source->url, 'text' => $source->url])
                                @if ($claim->quote) <div class="research-small">"{{ $claim->quote }}"</div> @endif
                            @else
                                @include('research::parts.basis', ['ids' => $claim->evidence_claim_ids, 'upload' => $claim->is_based_on_upload])
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
