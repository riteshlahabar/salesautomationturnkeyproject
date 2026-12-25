<div class="figures">
@foreach ($block['items'] as $item)
<div class="figure"><strong>{{ $item['value'] }}</strong><span>{{ $item['label'] }}</span></div>
@endforeach
</div>
