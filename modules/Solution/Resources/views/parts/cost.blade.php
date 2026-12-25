@php
    use Modules\Shared\Support\Money;
    use Modules\Solution\Enums\Role;

    $cost = $calculation->cost_parts;
@endphp
<x-filament::section heading="Cost">
    <x-slot name="afterHeader">@include('solution::parts.internal')</x-slot>
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th>Cost</th><th>Hours</th><th>Amount</th></tr></thead>
            <tbody>
                @foreach ($cost['roles'] as $part)
                    <tr><td>{{ Role::from($part['role'])->label() }}</td><td>{{ $part['hours'] }}</td><td>{{ Money::format($part['cost_paise']) }}</td></tr>
                @endforeach
                <tr><td>Server, first year</td><td></td><td>{{ Money::format($cost['server_paise']) }}</td></tr>
                <tr><td>Third-party services</td><td></td><td>{{ Money::format($cost['third_party_paise']) }}</td></tr>
                <tr><td><strong>Total cost</strong></td><td></td><td><strong>{{ Money::format($calculation->cost_paise) }}</strong></td></tr>
            </tbody>
        </table>
    </div>
</x-filament::section>

<x-filament::section heading="Margin and price limits">
    <x-slot name="afterHeader">@include('solution::parts.internal')</x-slot>
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th>Price</th><th>Amount</th></tr></thead>
            <tbody>
                <tr><td>Price now</td><td>{{ Money::format($calculation->price_paise) }}</td></tr>
                <tr><td>Gross margin</td><td>{{ Money::format($calculation->gross_margin_paise) }} ({{ $calculation->marginPercent() }}%)</td></tr>
                <tr><td>Target close price</td><td>{{ Money::format($calculation->target_close_paise) }}</td></tr>
                <tr><td>Negotiation range</td><td>{{ Money::format($calculation->negotiation_low_paise) }} to {{ Money::format($calculation->price_paise) }}</td></tr>
                <tr><td>Minimum price<div class="research-small">{{ $calculation->minimumPrice->solution }}</div></td><td>{{ Money::format($calculation->minimum_price_paise) }}</td></tr>
            </tbody>
        </table>
    </div>
</x-filament::section>
