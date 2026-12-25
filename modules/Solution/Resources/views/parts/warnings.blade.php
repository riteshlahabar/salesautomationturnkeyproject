@php use Modules\Solution\Enums\RiskKind; @endphp
<x-filament::section heading="Flags and risks">
    <x-slot name="afterHeader">@include('solution::parts.internal')</x-slot>
    <div class="research-text">
        <p><strong>Flags</strong></p>
        <ul>
            @forelse ($report->flags as $flag)
                <li><strong>{{ $flag['kind']->getLabel() }}:</strong> {{ $flag['text'] }}</li>
            @empty
                <li>None.</li>
            @endforelse
        </ul>
        <p><strong>Risks and dependencies</strong></p>
        <ul>
            @forelse ($solution->risks as $risk)
                <li><strong>{{ RiskKind::from($risk['kind'])->getLabel() }}:</strong> {{ $risk['text'] }}</li>
            @empty
                <li>None.</li>
            @endforelse
        </ul>
    </div>
</x-filament::section>
