@php
    use Modules\Proposal\Filament\Resources\Proposals\ProposalResource;
    use Modules\Shared\Support\DisplayTime;
    use Modules\Shared\Support\Money;
@endphp
<x-filament::section heading="Versions">
    <div class="proposal-scroll">
        <table class="proposal-table">
            <thead><tr><th>Version</th><th>Made on</th><th>Decision</th><th>Price</th><th>By</th><th>Sent on</th></tr></thead>
            <tbody>
                @foreach ($versions as $other)
                    <tr>
                        <td>
                            @if ($other->is($version))
                                <strong>{{ $other->version }}</strong>
                            @else
                                <a href="{{ ProposalResource::getUrl('version', ['record' => $proposal->id, 'version' => $other->version]) }}">{{ $other->version }}</a>
                            @endif
                        </td>
                        <td>{{ DisplayTime::format($other->created_at) }}</td>
                        <td>{{ $other->status->getLabel() }}</td>
                        <td>{{ Money::format($other->essentials_price_paise) }}</td>
                        <td>{{ $other->decider->name ?? '-' }}</td>
                        <td>{{ DisplayTime::format($proposal->sent?->versions->firstWhere('version', $other->version)?->sent_at) ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
