<div class="cards">
@foreach ($block['items'] as $item)
<div class="card">
<h3>{{ $item['title'] }}</h3>
<p>{{ $item['text'] }}</p>
@if ($item['note'] !== '')
<p class="note">{{ $item['note'] }}</p>
@endif
<button type="button" class="action" data-do="choose" aria-pressed="false">{{ $block['action'] }}</button>
</div>
@endforeach
</div>
<p class="count" data-count="text" role="status"></p>
