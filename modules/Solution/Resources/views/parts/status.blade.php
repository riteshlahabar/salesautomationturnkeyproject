@php
    use Modules\Research\Filament\Resources\Dossiers\DossierResource;
    use Modules\Shared\Support\DisplayTime;
    use Modules\Solution\Enums\SolutionStatus;
@endphp
<x-filament::section heading="Status" description="Parts marked Internal are never shown to a client.">
    <x-slot name="afterHeader">@include('solution::parts.internal')</x-slot>
    <div class="research-text" @if ($solution->status === SolutionStatus::Designing) wire:poll.10s @endif>
        <p>
            <x-filament::badge :color="$solution->status->getColor()" class="research-badge">{{ $solution->status->getLabel() }}</x-filament::badge>
            Version {{ $solution->version }}. Started {{ DisplayTime::format($solution->created_at) }}.
            @if ($solution->designed_at) Designed {{ DisplayTime::format($solution->designed_at) }}. @endif
        </p>
        @if ($solution->status_reason)
            <p class="research-problem"><strong>Why:</strong> {{ $solution->status_reason }}</p>
        @endif
        @if ($solution->complexity)
            <p><strong>Complexity: {{ $solution->complexity->getLabel() }}.</strong> {{ $solution->complexity_reason }}</p>
        @endif
        <p>
            {{ $solution->business->business_name }}, {{ $solution->business->mobile }}, {{ $solution->business->city_village }}
            @if (DossierResource::canViewAny())
                <a href="{{ DossierResource::getUrl('view', ['business' => $solution->business_id]) }}">Open the research</a>
            @endif
        </p>
    </div>
</x-filament::section>
