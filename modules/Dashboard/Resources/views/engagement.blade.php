{{-- Names, labels and sections come from the visitor's browser: print them with {{ }} only. --}}
@use('Modules\Dashboard\Support\Duration')
<x-filament-panels::page>
    @include('dashboard::parts.style')
    @include('dashboard::parts.summary')
    @include('dashboard::parts.timeline')

    <x-filament::section heading="Time per section">
        @if ($sections === [])
            <p class="dash-text">No time was measured yet.</p>
        @else
            <div class="dash-bars">
                @foreach ($sections as $section => $seconds)
                    @include('dashboard::parts.bar', [
                        'label' => $section,
                        'text' => Duration::format($seconds),
                        'value' => $seconds,
                        'highest' => max($sections),
                        'url' => null,
                    ])
                @endforeach
            </div>
        @endif
    </x-filament::section>

    @include('dashboard::parts.bookings')
    @include('dashboard::parts.clicks')
    @include('dashboard::parts.openings')
</x-filament-panels::page>
