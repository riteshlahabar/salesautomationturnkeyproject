@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Latest visits">
    @if ($visits->isEmpty())
        <p class="dash-text">The proposal was not opened yet.</p>
    @else
        <div class="dash-scroll">
            <table class="dash-table">
                <thead><tr><th>Time</th><th>Version</th></tr></thead>
                <tbody>
                    @foreach ($visits as $visit)
                        <tr><td>{{ DisplayTime::format($visit->occurred_at) }}</td><td>{{ $visit->version ?? '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
