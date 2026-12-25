@php
    $basis = collect($ids)->map(fn ($id) => $numbers[$id] ?? null)->filter()->map(fn (int $number): string => '#'.$number);
@endphp
{{ $basis->when($upload, fn ($basis) => $basis->push('uploaded details'))->implode(', ') ?: '-' }}
