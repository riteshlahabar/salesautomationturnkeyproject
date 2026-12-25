@use('Modules\Dashboard\Support\ClickName')
@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Latest clicks">
    @if ($clicks->isEmpty())
        <p class="dash-text">Nothing was clicked yet.</p>
    @else
        <div class="dash-scroll">
            <table class="dash-table">
                <thead><tr><th>Time</th><th>Button</th><th>Text</th><th>Section</th></tr></thead>
                <tbody>
                    @foreach ($clicks as $click)
                        <tr>
                            <td>{{ DisplayTime::format($click->occurred_at) }}</td>
                            <td>{{ ClickName::of($click->type) }}</td>
                            <td>{{ $click->label ?? '-' }}</td>
                            <td>{{ $click->section ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
