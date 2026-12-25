{{-- label, text, value and highest; url if there is a list --}}
<div class="dash-bar">
    @if ($url)
        <a class="dash-label" href="{{ $url }}">{{ $label }}</a>
    @else
        <span class="dash-label">{{ $label }}</span>
    @endif
    <strong class="dash-number">{{ $text }}</strong>
    <div class="dash-track" aria-hidden="true"><div class="dash-fill" style="width: {{ $highest > 0 ? min(100, intdiv($value * 100, $highest)) : 0 }}%"></div></div>
</div>
