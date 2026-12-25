@php use Modules\Shared\Support\Money; @endphp
<x-filament::section heading="Offer">
    <x-slot name="afterHeader">@include('solution::parts.client')</x-slot>
    <div class="research-text">
        <p><strong>{{ $solution->title }}</strong></p>
        <p>{{ $solution->summary }}</p>
        <p><strong>Price:</strong> {{ $report->pricePaise === null ? 'no price yet' : Money::format($report->pricePaise) }}</p>
    </div>
</x-filament::section>
