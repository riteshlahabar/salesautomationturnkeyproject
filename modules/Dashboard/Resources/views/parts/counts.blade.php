<ul class="dash-text">
    @foreach ($counts as $count)
        <li>
            <strong class="dash-number">{{ number_format($count->number) }}</strong>
            @if ($count->url) <a href="{{ $count->url }}">{{ $count->label }}</a> @else {{ $count->label }} @endif
        </li>
    @endforeach
</ul>
