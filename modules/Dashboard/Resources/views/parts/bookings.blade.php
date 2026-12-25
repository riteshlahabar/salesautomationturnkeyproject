@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Meetings booked">
    @if ($meetings->isEmpty())
        <p class="dash-text">No meeting was booked yet.</p>
    @else
        <div class="dash-scroll">
            <table class="dash-table">
                <thead><tr><th>Meeting time</th><th>Name</th><th>WhatsApp</th><th>Booked on</th></tr></thead>
                <tbody>
                    @foreach ($meetings as $meeting)
                        <tr>
                            <td>{{ DisplayTime::format($meeting->booking_starts_at) ?: 'Not known' }}</td>
                            <td>{{ $meeting->booking_name ?? '-' }}</td>
                            <td>{{ $meeting->booking_whatsapp ?? '-' }}</td>
                            <td>{{ DisplayTime::format($meeting->occurred_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
