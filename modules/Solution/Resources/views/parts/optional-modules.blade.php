@php
    use Modules\Shared\Support\Money;

    $internal = collect($calculation?->optional_modules)->keyBy('module_id');
@endphp
<x-filament::section heading="Optional modules" description="Not in the price above.">
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr>
                <th class="research-wide">Module @include('solution::parts.client')</th>
                <th>Price @include('solution::parts.client')</th>
                @if ($calculation) <th>Cost and minimum @include('solution::parts.internal')</th> @endif
                <th>How it is made @include('solution::parts.internal')</th>
                <th>Catalogue @include('solution::parts.internal')</th>
            </tr></thead>
            <tbody>
                @foreach ($modules as $module)
                    <tr>
                        <td><strong>{{ $module->name }}</strong><div>{{ $module->description }}</div></td>
                        <td>{{ isset($report->optionalPricesPaise[$module->id]) ? Money::format($report->optionalPricesPaise[$module->id]) : '-' }}</td>
                        @if ($calculation)
                            <td>
                                Cost {{ Money::format($internal[$module->id]['cost_paise']) }}
                                <div>Minimum {{ Money::format($internal[$module->id]['minimum_price_paise']) }}</div>
                            </td>
                        @endif
                        @include('solution::parts.fit')
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
