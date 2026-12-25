{{-- Names and texts come from uploads, websites and the AI: print them with {{ }} only. --}}
@php
    use Modules\Proposal\Enums\ProposalState;
    use Modules\Proposal\Filament\Resources\Proposals\ProposalResource;
    use Modules\Shared\Support\DisplayTime;
@endphp

<x-filament-panels::page>
    @include('proposal::parts.style')

    <x-filament::section heading="Status">
        <div class="proposal-text" @if ($state->isRunning()) wire:poll.10s @endif>
            <p>
                <x-filament::badge :color="$state->getColor()" class="proposal-badge">{{ $state->getLabel() }}</x-filament::badge>
                Version {{ $version->version }}, made on {{ DisplayTime::format($version->created_at) }}.
            </p>
            @if ($proposal->latestVersion->isNot($version))
                <p>This is not the newest version.
                    <a href="{{ ProposalResource::getUrl('view', ['record' => $proposal->id]) }}">Open version {{ $proposal->latestVersion->version }}</a>
                </p>
            @endif
            @if ($version->failure_reason)
                <p class="proposal-problem"><strong>Why writing failed:</strong> {{ $version->failure_reason }}</p>
            @endif
            @if ($change)
                <p class="proposal-problem"><strong>Out of date:</strong> {{ $change }} This version cannot be approved.</p>
            @endif
            @if ($version->sent_back_reason)
                <p class="proposal-problem"><strong>Sent back{{ $version->decider ? ' by '.$version->decider->name : '' }}:</strong> {{ $version->sent_back_reason }}</p>
            @elseif ($version->decided_at)
                <p>Approved{{ $version->decider ? ' by '.$version->decider->name : '' }} on {{ DisplayTime::format($version->decided_at) }}.</p>
            @endif
            @if ($state === ProposalState::SendingFailed)
                <p class="proposal-problem"><strong>Why sending failed:</strong> {{ $proposal->sent->failure_reason }}</p>
            @endif
            @if ($demoWarning)
                <p class="proposal-problem"><strong>Check the demo:</strong> {{ $demoWarning }}</p>
            @endif
            @if ($sending)
                <p>Sent on {{ DisplayTime::format($sending->sent_at) }}.</p>
            @endif
        </div>
        @if ($proposal->sent?->url)
            @include('proposal::parts.link', ['url' => $proposal->sent->url])
        @endif
    </x-filament::section>

    @if ($proposal->result)
        @include('proposal::parts.result', ['result' => $proposal->result])
    @endif

    @if ($checks !== [])
        @include('proposal::parts.checks')
    @endif

    @include('proposal::parts.sent-fields')

    @if ($content)
        @include('proposal::parts.evidence')
    @endif

    <x-filament::section heading="Demo in the proposal" :description="'Demo version '.$version->demoVersion->version">
        <iframe class="proposal-demo" src="{{ route('proposals.demo', $version) }}" title="Demo" loading="lazy" sandbox="allow-scripts"></iframe>
        <p class="proposal-text"><a href="{{ route('proposals.demo', $version) }}" target="_blank" rel="noopener noreferrer">Open the demo in its own tab</a></p>
    </x-filament::section>

    @include('proposal::parts.versions')
</x-filament-panels::page>
