@if (in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $text }}</a>@else{{ $text }}@endif
