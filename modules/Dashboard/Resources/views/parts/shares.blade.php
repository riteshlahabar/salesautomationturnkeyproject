{{-- counts: a list of Count; isMoney when the numbers are paise --}}
@use('Modules\Shared\Support\Money')
@php($highest = max([0, ...array_column($counts, 'number')]))
<div class="dash-bars">
    @foreach ($counts as $count)
        @include('dashboard::parts.bar', [
            'label' => $count->label,
            'text' => ($isMoney ?? false) ? Money::format($count->number) : number_format($count->number),
            'value' => $count->number,
            'highest' => $highest,
            'url' => $count->url,
        ])
    @endforeach
</div>
