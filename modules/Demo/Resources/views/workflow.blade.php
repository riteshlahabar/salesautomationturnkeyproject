<div class="block" id="{{ $workflowId }}" data-kind="workflow" data-part="{{ $workflowId }}">
<div class="block-head"><h2>Try it: {{ $workflow['title'] }}</h2><span class="tag" data-label="simulated">Simulated</span></div>
<ol class="steps">
@foreach ($workflow['steps'] as $step)
<li data-step="{{ $loop->first ? 'current' : 'open' }}">
<strong>{{ $step['title'] }}</strong>
<p>{{ $step['text'] }}</p>
<p class="result" data-result="text" hidden="hidden">{{ $step['result'] }}</p>
</li>
@endforeach
</ol>
<button type="button" class="action" data-do="step">Do this step</button>
</div>
