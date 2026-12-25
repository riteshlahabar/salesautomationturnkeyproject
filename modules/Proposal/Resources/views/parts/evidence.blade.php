<x-filament::section heading="What it is based on" description="Verified facts are shown as they are. The rest is shown to the client after the words &quot;As we understand it&quot;.">
    <div class="proposal-scroll">
        <table class="proposal-table">
            <thead><tr><th>Part</th><th class="proposal-wide">Sentence</th><th>Shown as</th><th class="proposal-wide">Research behind it</th></tr></thead>
            <tbody>
                @foreach ($content->statements as $statement)
                    <tr>
                        <td>{{ $statement->section->getLabel() }}</td>
                        <td>{{ $statement->text }}</td>
                        <td>
                            <x-filament::badge :color="$statement->isFact ? 'success' : 'info'">{{ $statement->isFact ? 'Fact' : 'Our understanding' }}</x-filament::badge>
                        </td>
                        <td>
                            @foreach ($statement->claimIds as $id)
                                @if ($claim = $claims->get($id))
                                    <div>{{ $claim->statement }} <span class="proposal-small">({{ $claim->kind->getLabel() }})</span></div>
                                @endif
                            @endforeach
                            @if ($statement->isFromUpload) <div>The uploaded details</div> @endif
                            @if ($statement->basis() === []) <div class="proposal-problem">Nothing</div> @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
