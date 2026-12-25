{{-- Two cells: how a module is made, and what it uses from the catalogue. --}}
<td>
    {{ ucfirst($module->fit->label()) }}
    @if ($module->fit_note) <div class="research-small">{{ $module->fit_note }}</div> @endif
</td>
<td>
    @if ($module->service) <div>Service: {{ $module->service->name }}</div> @endif
    @if ($module->component)
        <div>Component: {{ $module->component->name }}</div>
        <div class="research-small">{{ $module->component->readiness->getLabel() }}</div>
    @endif
    @if (! $module->service && ! $module->component) - @endif
</td>
