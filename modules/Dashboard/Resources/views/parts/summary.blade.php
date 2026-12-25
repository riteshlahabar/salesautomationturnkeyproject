@use('Modules\Dashboard\Support\Duration')
@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Summary">
    <div class="dash-text">
        <dl class="dash-tiles">
            <div><dt>Visits</dt><dd>{{ number_format($proposal->visits) }}</dd></div>
            <div><dt>Repeat visits</dt><dd>{{ number_format($proposal->repeat_visits) }}</dd></div>
            <div><dt>Time spent</dt><dd>{{ Duration::format($proposal->active_seconds) }}</dd></div>
            <div><dt>Main button clicks</dt><dd>{{ number_format($proposal->cta_clicks) }}</dd></div>
            <div><dt>Meetings booked</dt><dd>{{ number_format($proposal->bookings) }}</dd></div>
            <div><dt>Interest score</dt><dd>{{ $proposal->intent_score }}</dd></div>
        </dl>
        <p>
            @if ($proposal->latestVersion) Version {{ $proposal->latestVersion->version }} sent on {{ DisplayTime::format($proposal->latestVersion->sent_at) }}. @else Not sent yet. @endif
            @if ($proposal->last_activity_at) Last seen on {{ DisplayTime::format($proposal->last_activity_at) }}. @endif
            @if ($proposal->intent_level) Interest: {{ ucfirst(strtolower($proposal->intent_level->value)) }}. @endif
        </p>
        @if ($proposal->failure_reason) <p><strong>The last sending failed:</strong> {{ $proposal->failure_reason }}</p> @endif
        {{-- The IntentScore module only saves http and https links. --}}
        @if ($proposal->url) <p><a href="{{ $proposal->url }}" target="_blank" rel="noopener noreferrer">Open the proposal</a></p> @endif
    </div>
</x-filament::section>
