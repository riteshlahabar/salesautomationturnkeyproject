<x-filament::section heading="Needs">
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr>
                <th class="research-wide">Need @include('solution::parts.client')</th>
                <th class="research-wide">Research it rests on @include('solution::parts.internal')</th>
            </tr></thead>
            <tbody>
                @foreach ($needs as $need)
                    <tr>
                        <td><strong>{{ $need['title'] }}</strong><div>{{ $need['description'] }}</div></td>
                        <td>
                            @foreach ($report->opportunities->only($need['opportunity_ids']) as $opportunity)
                                <div>Opportunity: {{ $opportunity->title }}</div>
                                <div class="research-small">{{ $opportunity->kind->getLabel() }}, confidence: {{ $opportunity->confidence->getLabel() }}</div>
                            @endforeach
                            @foreach ($report->claims->only($need['claim_ids']) as $claim)
                                <div>{{ $claim->statement }}</div>
                                <div class="research-small">
                                    {{ $claim->kind->getLabel() }}, confidence: {{ $claim->confidence->getLabel() }}
                                    @if ($claim->source) - @include('research::parts.link', ['url' => $claim->source->url, 'text' => $claim->source->url]) @endif
                                </div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
