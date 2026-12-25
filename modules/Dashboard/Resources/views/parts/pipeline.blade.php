<x-filament::section heading="Pipeline" :description="$selected->label().': what reached each step. Each business or proposal counts once.'">
    @include('dashboard::parts.shares', ['counts' => $steps])
</x-filament::section>
