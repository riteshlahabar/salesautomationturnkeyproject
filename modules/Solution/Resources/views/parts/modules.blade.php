<x-filament::section heading="Modules">
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr>
                <th class="research-wide">Module @include('solution::parts.client')</th>
                <th>How it is made @include('solution::parts.internal')</th>
                <th>Catalogue @include('solution::parts.internal')</th>
            </tr></thead>
            <tbody>
                @forelse ($modules as $module)
                    <tr>
                        <td><strong>{{ $module->name }}</strong><div>{{ $module->description }}</div></td>
                        @include('solution::parts.fit')
                    </tr>
                @empty
                    <tr><td colspan="3">No module answers a proven need.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>
