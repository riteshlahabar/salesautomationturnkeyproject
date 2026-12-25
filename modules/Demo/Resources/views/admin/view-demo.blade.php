{{-- The words of a demo come from the AI: print them with {{ }} only. --}}
@php
    use Modules\Demo\Enums\DemoStatus;
    use Modules\Shared\Support\DisplayTime;
@endphp

<x-filament-panels::page>
    @include('research::parts.style')

    <x-filament::section heading="Status">
        <div class="research-text" @if ($demo->status === DemoStatus::Running) wire:poll.10s @endif>
            <p>
                <x-filament::badge :color="$demo->status->getColor()" class="research-badge">{{ $demo->status->getLabel() }}</x-filament::badge>
                Started {{ DisplayTime::format($demo->created_at) }}. Last change {{ DisplayTime::format($demo->updated_at) }}.
            </p>
            @if ($demo->status === DemoStatus::Running)
                <p>The demo is being made and tested. This page shows the result by itself.</p>
            @elseif ($demo->status === DemoStatus::Ready)
                <p>The newest version passed its test, so it can be sent to the client.</p>
            @elseif ($demo->status === DemoStatus::Blocked)
                <p class="research-problem"><strong>Why it is blocked:</strong> the newest version still has critical defects after the last repair, so it cannot be sent. See the findings below, then make a new demo.</p>
            @elseif ($demo->failure_reason)
                <p class="research-problem"><strong>Why it failed:</strong> {{ $demo->failure_reason }}</p>
            @endif
        </div>
    </x-filament::section>

    @if ($shown !== null)
        @include('demo::admin.preview', ['version' => $shown])
    @endif

    @include('demo::admin.versions', ['versions' => $demo->versions, 'shown' => $shown])
</x-filament-panels::page>
