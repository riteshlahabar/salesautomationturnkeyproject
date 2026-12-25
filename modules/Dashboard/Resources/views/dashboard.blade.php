{{-- Names, labels and reasons come from visitors, uploads or the AI: print them with {{ }} only. --}}
<x-filament-panels::page>
    @include('dashboard::parts.style')

    <div class="dash-stack" wire:poll.60s>
        @include('dashboard::parts.briefing')

        @if ($value) @include('dashboard::parts.target') @endif

        @if ($alerts) @include('dashboard::parts.alerts') @endif

        @if ($steps !== [])
            @include('dashboard::parts.period')
            @include('dashboard::parts.pipeline')
        @endif
        @if ($value) @include('dashboard::parts.value') @endif
        @if ($results) @include('dashboard::parts.results') @endif

        <div class="dash-grid">
            @if ($work->waiting !== [])
                <x-filament::section heading="Waiting for a person">
                    @include('dashboard::parts.counts', ['counts' => $work->waiting])
                </x-filament::section>
            @endif
            @if ($work->running !== [])
                <x-filament::section heading="Being worked on now">
                    @include('dashboard::parts.counts', ['counts' => $work->running])
                </x-filament::section>
            @endif
            @if ($meetings) @include('dashboard::parts.meetings') @endif
            @if ($visits) @include('dashboard::parts.visits') @endif
            @if ($ai) @include('dashboard::parts.ai') @endif
        </div>

        @unless ($opportunities->isHidden()) @include('dashboard::parts.opportunities') @endunless
    </div>
</x-filament-panels::page>
