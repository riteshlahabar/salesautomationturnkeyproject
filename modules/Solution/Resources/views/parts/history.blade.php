@php
    use Modules\Shared\Support\DisplayTime;
    use Modules\Shared\Support\Money;
    use Modules\Solution\Enums\CalculationKind;
@endphp
<x-filament::section heading="Price history" description="Newest first. Nothing here can be changed.">
    <x-slot name="afterHeader">@include('solution::parts.internal')</x-slot>
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th>When</th><th>Who</th><th>Old price</th><th>New price</th><th class="research-wide">Why</th></tr></thead>
            <tbody>
                @foreach ($history as $line)
                    <tr>
                        <td>{{ DisplayTime::format($line->created_at) }}</td>
                        <td>{{ $line->kind === CalculationKind::Calculated ? 'System' : ($line->user->name ?? 'A deleted user') }}</td>
                        <td>{{ $line->old_price_paise === null ? '-' : Money::format($line->old_price_paise) }}</td>
                        <td>{{ Money::format($line->price_paise) }}</td>
                        <td>
                            @if ($line->kind === CalculationKind::Calculated)
                                Worked out from the cost.
                                @foreach ($line->assumptions as $assumption) <div class="research-small">{{ $assumption }}</div> @endforeach
                            @else
                                {{ $line->reason }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
