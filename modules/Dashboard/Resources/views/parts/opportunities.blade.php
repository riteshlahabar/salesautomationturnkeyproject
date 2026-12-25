<x-filament::section heading="Opportunities" description="As they are now, from the newest research and solution of each business.">
    <div class="dash-grid">
        @if ($opportunities->best)
            <div class="dash-part">
                <h3>Best opportunities{{ $opportunitiesWithoutSent ? ' without a sent proposal' : '' }}</h3>
                @if ($opportunities->best->isEmpty())
                    <p class="dash-text">There is none now.</p>
                @else
                    <div class="dash-scroll">
                        <table class="dash-table">
                            <thead><tr><th>Business</th><th>Score of 100</th><th>Category</th></tr></thead>
                            <tbody>
                                @foreach ($opportunities->best as $dossier)
                                    <tr>
                                        <td><a href="{{ $links->research($dossier->business_id) }}">{{ $dossier->business->business_name }}</a></td>
                                        <td>{{ $dossier->score->total }}</td>
                                        <td>{{ $dossier->score->category->getLabel() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
        @foreach ([
            ['Businesses by score', $opportunities->scores, 'No business has a score yet.', null],
            ['Businesses by kind of opportunity', $opportunities->types, 'No opportunity was found yet.', 'A business can have more than one kind.'],
            ['Estimated value by solution', $opportunities->values, 'No solution has a price yet.', 'The price of each solution now, sent or not. A business without a priced solution has no value.'],
            ['Businesses by type', $opportunities->industries, 'There is no business yet.', null],
        ] as [$heading, $counts, $empty, $note])
            @continue($counts === null)
            <div class="dash-part">
                <h3>{{ $heading }}</h3>
                @if ($counts === [])
                    <p class="dash-text">{{ $empty }}</p>
                @else
                    @if ($note) <p class="dash-small">{{ $note }}</p> @endif
                    @include('dashboard::parts.shares', ['isMoney' => $counts === $opportunities->values])
                @endif
            </div>
        @endforeach
    </div>
</x-filament::section>
