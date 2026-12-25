@php
    use Modules\Proposal\Enums\Section;
    use Modules\Proposal\Services\BusinessDetails;
    use Modules\Shared\Support\Money;
@endphp
<x-filament::section heading="What the portal gets" description="Exactly these prices, texts and details, and the demo below.">
    <dl class="proposal-fields">
        <dt>Price: Essentials</dt>
        <dd>{{ Money::format($version->essentials_price_paise) }}</dd>
        <dt>Price: Plus</dt>
        <dd>{{ Money::format($version->plus_price_paise) }}</dd>
        @if ($version->fields)
            <dt>Main text</dt>
            <dd class="proposal-lines">{{ $version->fields['personalized_message'] }}</dd>
            <dt>The opportunity</dt>
            <dd class="proposal-lines">{{ $version->fields['opportunity'] ?: '-' }}</dd>
            @foreach ($version->fields['answers'] as $section => $text)
                <dt>{{ Section::from($section)->getLabel() }}</dt>
                <dd class="proposal-lines">{{ $text }}</dd>
            @endforeach
        @endif
        @foreach (BusinessDetails::FIELDS as $field => [, $label])
            @if (filled($version->details[$field]))
                <dt>{{ $label }}</dt>
                <dd>{{ $version->details[$field] }}</dd>
            @endif
        @endforeach
    </dl>
</x-filament::section>
