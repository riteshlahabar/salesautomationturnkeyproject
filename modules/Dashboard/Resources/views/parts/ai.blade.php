@use('Modules\Dashboard\Data\AiMonth')
<x-filament::section heading="AI spending this month">
    <div class="dash-text">
        @if ($ai->limit === null)
            <p><strong>{{ AiMonth::dollars($ai->spent) }}</strong> used. No monthly limit is set, so no AI work is done.</p>
        @else
            <div class="dash-bars">
                @include('dashboard::parts.bar', [
                    'label' => $ai->percent().'% of the limit',
                    'text' => AiMonth::dollars($ai->spent),
                    'value' => $ai->spent,
                    'highest' => $ai->limit,
                    'url' => null,
                ])
            </div>
            <p>The limit is {{ AiMonth::dollars($ai->limit) }}. Money set aside for work that is still running is counted too.</p>
        @endif
    </div>
</x-filament::section>
