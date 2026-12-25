<x-filament::section heading="Checks" description="Done by our own code. One problem is enough to stop the approval.">
    <ul class="proposal-checks">
        @foreach ($checks as $check)
            <li>
                <x-filament::badge :color="$check->problems === [] ? 'success' : 'danger'" class="proposal-badge">{{ $check->problems === [] ? 'Passed' : 'Failed' }}</x-filament::badge>
                {{ $check->label }}
                @if ($check->problems !== [])
                    <ul class="proposal-problem">
                        @foreach ($check->problems as $problem)
                            <li>{{ $problem }}</li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</x-filament::section>
