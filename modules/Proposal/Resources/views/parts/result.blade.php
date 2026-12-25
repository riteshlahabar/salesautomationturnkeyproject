@php
    use Modules\Proposal\Enums\ProposalOutcome;
    use Modules\Shared\Support\DisplayTime;
    use Modules\Shared\Support\Money;
@endphp
<x-filament::section heading="Result">
    <div class="proposal-text">
        <p>
            <x-filament::badge :color="$result->outcome->getColor()" class="proposal-badge">{{ $result->outcome->getLabel() }}</x-filament::badge>
            on {{ DisplayTime::format($result->decided_at) }}{{ $result->recorder ? ', saved by '.$result->recorder->name : '' }}.
        </p>
        @if ($result->outcome === ProposalOutcome::Won)
            <p>Deal value <strong>{{ Money::format($result->deal_value_paise) }}</strong>, advance received <strong>{{ Money::format($result->advance_paise) }}</strong>.</p>
        @else
            <p><strong>{{ $result->lost_reason->getLabel() }}.</strong> <span class="proposal-lines">{{ $result->note }}</span></p>
        @endif
    </div>
</x-filament::section>
