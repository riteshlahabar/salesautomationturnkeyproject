<x-filament::section heading="Sources">
    <div class="research-scroll">
        <table class="research-table">
            <thead><tr><th class="research-wide">Page</th><th class="research-wide">Title</th><th>Read on</th></tr></thead>
            <tbody>
                @foreach ($sources as $source)
                    <tr>
                        <td>@include('research::parts.link', ['url' => $source->url, 'text' => $source->url])</td>
                        <td>{{ $source->title }}</td>
                        <td>{{ \Modules\Shared\Support\DisplayTime::format($source->fetched_at) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
