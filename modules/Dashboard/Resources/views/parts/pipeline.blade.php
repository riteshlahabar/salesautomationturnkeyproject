@use('Modules\Dashboard\Enums\DashboardPeriod')
<x-filament::section heading="Pipeline" description="What reached each step in this time. Each business or proposal counts once.">
    <div class="dash-tabs">
        <x-filament::tabs label="Date range">
            @foreach (DashboardPeriod::cases() as $choice)
                <x-filament::tabs.item :active="$choice === $selected" wire:click="$set('period', '{{ $choice->value }}')">{{ $choice->label() }}</x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>
    </div>
    <div class="dash-bars">
        @foreach ($steps as $step)
            @include('dashboard::parts.bar', [
                'label' => $step->label,
                'text' => number_format($step->number),
                'value' => $step->number,
                'highest' => max(array_column($steps, 'number')),
                'url' => $step->url,
            ])
        @endforeach
    </div>
</x-filament::section>
