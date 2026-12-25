@use('Modules\Shared\Support\DisplayTime')
<x-filament::section heading="Daily briefing">
    <div class="dash-text">
        <h3>Next best actions</h3>
        @if ($actions === [])
            <p>Nothing needs you now.</p>
        @else
            <ol class="dash-actions">
                @foreach ($actions as $action)
                    <li>
                        @if ($action->url) <a href="{{ $action->url }}">{{ $action->title }}</a> @else <strong>{{ $action->title }}</strong> @endif
                        <div>{{ $action->reason }}</div>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($happened !== [])
            <h3>Since yesterday, {{ DisplayTime::format($yesterday) }}</h3>
            <div class="dash-facts">
                @if ($uploads)
                    <span>Rows uploaded <strong>{{ number_format($uploads->rows) }}</strong></span>
                    <span>New from uploads <strong>{{ number_format($uploads->added) }}</strong></span>
                    <span>Duplicates <strong>{{ number_format($uploads->duplicates) }}</strong></span>
                @endif
                @foreach ($happened as $step)
                    <span>{{ $step->label }} <strong>{{ number_format($step->number) }}</strong></span>
                @endforeach
            </div>
        @endif
    </div>
</x-filament::section>
