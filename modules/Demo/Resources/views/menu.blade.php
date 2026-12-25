<nav id="menu" aria-label="Main menu">
<div class="links">
<button type="button" data-go="start" aria-current="page">Start</button>
@foreach ($screens as $id => $screen)
<button type="button" data-go="{{ $id }}" data-part="{{ $id }}">{{ $screen['menu'] }}</button>
@endforeach
</div>
</nav>
