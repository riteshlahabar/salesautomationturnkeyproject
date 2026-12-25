@use('Modules\Dashboard\Enums\DashboardPeriod')
@use('Modules\Shared\Support\Money')
<x-filament::section heading="First-time proposal value" :description="$selected->label().': the main price of the first version that each client got. Later versions do not count.'">
    @if ($value->byIndustry === [])
        <p class="dash-text">No client got a first proposal in this time.</p>
    @else
        {{-- For today it is the number of the target above. --}}
        @if ($selected !== DashboardPeriod::Today)
            <p class="dash-total">{{ Money::format($value->period) }}</p>
        @endif
        <div class="dash-grid">
            <div class="dash-part"><h3>By business type</h3> @include('dashboard::parts.shares', ['counts' => $value->byIndustry, 'isMoney' => true])</div>
            <div class="dash-part"><h3>By solution</h3> @include('dashboard::parts.shares', ['counts' => $value->bySolution, 'isMoney' => true])</div>
        </div>
    @endif
</x-filament::section>
