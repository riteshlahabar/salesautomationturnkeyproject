@php
    $name = filament()->getBrandName();
    $initials = \Illuminate\Support\Str::of($name)->squish()->explode(' ')->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<span class="brand">
    <span class="brand-mark" aria-hidden="true">{{ $initials }}</span>
    <span class="brand-name">{{ $name }}</span>
</span>
