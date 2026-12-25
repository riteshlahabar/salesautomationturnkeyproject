<x-filament::section heading="Payments">
    <x-slot name="afterHeader">@include('solution::parts.client')</x-slot>
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th>Payment</th><th>Part</th><th>Amount</th></tr></thead>
            <tbody>
                @foreach ($milestones as $milestone)
                    <tr>
                        <td>{{ $milestone['name'] }}</td>
                        <td>{{ $milestone['percent'] }}%</td>
                        <td>{{ \Modules\Shared\Support\Money::format($milestone['amount_paise']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
