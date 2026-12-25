@php
    use Modules\Demo\Content\PartName;
    use Modules\Demo\Enums\Severity;
    use Modules\Shared\Support\DisplayTime;
@endphp

<x-filament::section heading="Versions and tests">
    @if ($versions->isEmpty())
        <p class="research-text">There is no version yet.</p>
    @else
        <div class="research-scroll">
            <table class="research-table">
                <thead><tr><th>Version</th><th>Made on</th><th>Made as</th><th>Test</th><th class="research-wide">Findings</th><th>Preview</th></tr></thead>
                <tbody>
                    @foreach ($versions as $version)
                        <tr>
                            <td>{{ $version->version }}</td>
                            <td>{{ DisplayTime::format($version->created_at) }}</td>
                            <td>{{ $version->repair_attempt === 0 ? 'First answer' : 'Repair '.$version->repair_attempt }}<div class="research-small">Round {{ $version->round }}</div></td>
                            <td>
                                @forelse ($version->tests as $test)
                                    <x-filament::badge :color="$test->is_publishable ? 'success' : 'danger'" class="research-badge">{{ $test->is_publishable ? 'Passed' : 'Not passed' }}</x-filament::badge>
                                    <div class="research-small">{{ DisplayTime::format($test->created_at) }}</div>
                                    <div class="research-small">{{ $test->critical_count }} critical, {{ $test->warning_count }} {{ $test->warning_count === 1 ? 'warning' : 'warnings' }}</div>
                                @empty
                                    Not tested yet
                                @endforelse
                            </td>
                            <td>
                                <div class="research-text">
                                    @foreach ($version->tests as $test)
                                        @forelse ($test->findings as $finding)
                                            @php($severity = Severity::from($finding['severity']))
                                            <div>
                                                <x-filament::badge :color="$severity->getColor()" class="research-badge">{{ $severity->getLabel() }}</x-filament::badge>
                                                <strong>{{ PartName::of($finding['part'], $version->content) }}:</strong> {{ $finding['message'] }}
                                            </div>
                                        @empty
                                            <div>No defects found.</div>
                                        @endforelse
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @if ($version->is($shown))
                                    Shown above
                                @elseif ($version->file_path !== null)
                                    <x-filament::link tag="button" wire:click="preview({{ $version->version }})">Show</x-filament::link>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
