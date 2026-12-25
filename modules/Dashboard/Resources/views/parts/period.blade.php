@use('Modules\Dashboard\Enums\DashboardPeriod')
{{-- For the pipeline, the proposal value and the results below it. --}}
<div class="dash-tabs">
    <x-filament::tabs label="Date range">
        @foreach (DashboardPeriod::cases() as $choice)
            <x-filament::tabs.item :active="$choice === $selected" wire:click="$set('period', '{{ $choice->value }}')">{{ $choice->label() }}</x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>
</div>
