{{-- Everything here comes from uploads, websites or the AI: print it with {{ }} only. --}}
@php
    use Modules\Research\Enums\DossierStatus;
    use Modules\Shared\Support\DisplayTime;

    $numbers = $dossier?->claims->pluck('id')->flip()->map(fn (int $position): int => $position + 1);
@endphp

<x-filament-panels::page>
    @include('research::parts.style')

    <x-filament::section heading="Status">
        <div class="research-text" @if ($dossier?->status === DossierStatus::Running) wire:poll.10s @endif>
            @if ($dossier === null)
                <p>There is no research for this business yet.</p>
            @else
                <p>
                    <x-filament::badge :color="$dossier->status->getColor()" class="research-badge">{{ $dossier->status->getLabel() }}</x-filament::badge>
                    Version {{ $dossier->version }}. Started {{ DisplayTime::format($dossier->created_at) }}.
                    @if ($dossier->completed_at) Finished {{ DisplayTime::format($dossier->completed_at) }}. @endif
                </p>
                @if ($dossier->failure_reason)
                    <p class="research-problem"><strong>Why it failed:</strong> {{ $dossier->failure_reason }}</p>
                @endif
                @if ($dossier->limitations !== [])
                    <p><strong>Limits of this research</strong></p>
                    <ul>
                        @foreach ($dossier->limitations as $limitation)
                            <li>{{ $limitation }}</li>
                        @endforeach
                    </ul>
                @endif
            @endif
            <p>
                {{ $business->mobile }}, {{ $business->city_village }}@if ($business->website), @include('research::parts.link', ['url' => $business->website, 'text' => $business->website]) @endif
            </p>
        </div>
    </x-filament::section>

    @if ($dossier?->score)
        @include('research::parts.score', ['score' => $dossier->score, 'numbers' => $numbers])
    @endif

    @if ($dossier?->opportunities->isNotEmpty())
        @include('research::parts.opportunities', ['opportunities' => $dossier->opportunities, 'numbers' => $numbers])
    @endif

    @if ($dossier?->claims->isNotEmpty())
        @include('research::parts.claims', ['claims' => $dossier->claims, 'sources' => $dossier->sources->keyBy('id'), 'numbers' => $numbers])
    @endif

    @if ($dossier?->sources->isNotEmpty())
        @include('research::parts.sources', ['sources' => $dossier->sources])
    @endif
</x-filament-panels::page>
