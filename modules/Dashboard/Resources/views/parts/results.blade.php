@use('Modules\Shared\Support\Money')
<x-filament::section heading="Won and lost" :description="$selected->label().': proposals whose result was recorded.'">
    <div class="dash-text">
        <dl class="dash-tiles">
            <div><dt>Won</dt><dd>{{ number_format($results->won) }}</dd></div>
            <div><dt>Deal value</dt><dd>{{ Money::format($results->dealValue) }}</dd></div>
            <div><dt>Advance received</dt><dd>{{ Money::format($results->advance) }}</dd></div>
            <div><dt>Lost</dt><dd>{{ number_format($results->lost) }}</dd></div>
        </dl>
        @if ($results->lostReasons !== [])
            <h3>Why lost</h3>
            @include('dashboard::parts.shares', ['counts' => $results->lostReasons])
        @endif
    </div>
</x-filament::section>
