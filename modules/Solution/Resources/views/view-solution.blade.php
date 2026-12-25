{{-- Everything here comes from uploads, websites or the AI: print it with {{ }} only. --}}
{{-- Cost, margin, minimum price and history: only inside a check of $report->history, which is null without the right. --}}
@php
    $solution = $report->solution;
    $calculation = $report->currentCalculation();
    [$optional, $main] = $solution->modules->partition(fn ($module): bool => $module->is_optional);
@endphp

<x-filament-panels::page>
    @include('research::parts.style')

    @include('solution::parts.status')

    @if ($solution->designed_at)
        @include('solution::parts.offer')
        @include('solution::parts.needs', ['needs' => $solution->needs])
        @include('solution::parts.modules', ['modules' => $main])
        @includeWhen($optional->isNotEmpty(), 'solution::parts.optional-modules', ['modules' => $optional])
        @include('solution::parts.warnings')
    @endif

    @if ($calculation)
        @include('solution::parts.cost')
        @include('solution::parts.milestones', ['milestones' => $calculation->milestones])
        @include('solution::parts.history', ['history' => $report->history])
    @endif
</x-filament-panels::page>
