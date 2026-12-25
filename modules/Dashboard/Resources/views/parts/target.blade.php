@use('Modules\Shared\Support\Money')
<x-filament::section heading="Today's target" :description="Money::format($value->target).' of first-time proposal value a day, from midnight in India.'">
    <div class="dash-bars">
        @include('dashboard::parts.bar', [
            'label' => $value->percentOfTarget().'% of the target',
            'text' => Money::format($value->today),
            'value' => $value->today,
            'highest' => $value->target,
            'url' => null,
        ])
    </div>
</x-filament::section>
