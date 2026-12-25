@use('Modules\Dashboard\Services\ClientTimeline')
@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Timeline" :description="'Newest first. Of visits, clicks and meetings only the newest '.ClientTimeline::MOST_EVENTS.'.'">
    @if ($timeline === [])
        <p class="dash-text">Nothing happened yet.</p>
    @else
        <div class="dash-scroll">
            <table class="dash-table">
                <thead><tr><th>Time</th><th>What happened</th><th>Details</th></tr></thead>
                <tbody>
                    @foreach ($timeline as $item)
                        <tr><td>{{ DisplayTime::format($item->time) }}</td><td>{{ $item->title }}</td><td>{{ $item->detail ?: '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
