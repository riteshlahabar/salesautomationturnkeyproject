<div class="chart">
@foreach ($block['bars'] as $bar)
<div class="bar">
<span>{{ $bar['label'] }}</span>
<svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect class="bar-back" width="100" height="10"></rect><rect class="bar-fill" width="{{ $bar['percent'] }}" height="10"></rect></svg>
<span class="amount">{{ $bar['amount'] }} {{ $block['unit'] }}</span>
</div>
@endforeach
</div>
