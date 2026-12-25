<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta http-equiv="Content-Security-Policy" content="{{ $policy }}"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<meta name="robots" content="noindex, nofollow"/>
<meta name="referrer" content="no-referrer"/>
<title>{{ $business }} - demo</title>
{{-- Only these two are printed as they are: our own files. --}}
<style>{!! $style !!}</style>
</head>
<body>
<p class="sample-bar" data-label="sample">Demo with sample data. Nothing here is real, sent or saved.</p>
<header class="top">
<div class="brand">
<span class="mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($business, 0, 1)) }}</span>
<strong data-business="name">{{ $business }}</strong>
</div>
<button type="button" class="menu-button" data-do="menu" aria-expanded="false" aria-controls="menu">Menu</button>
</header>
<div class="frame">
<nav id="menu" aria-label="Main menu">
<button type="button" data-go="start" aria-current="page">Start</button>
@foreach ($screens as $id => $screen)
<button type="button" data-go="{{ $id }}" data-part="{{ $id }}">{{ $screen['menu'] }}</button>
@endforeach
</nav>
<main>
<section id="start" class="screen" data-screen="start" data-part="start">
<h1 tabindex="-1">Welcome to <span data-business="name">{{ $business }}</span></h1>
<p class="intro">{{ $welcome }}</p>
<h2>What you can try</h2>
<div class="cards">
@foreach ($screens as $id => $screen)
<div class="card" data-part="{{ $id }}">
<h3>{{ $screen['heading'] }}</h3>
<p>{{ $screen['intro'] }}</p>
<button type="button" class="action" data-go="{{ $id }}">Open {{ $screen['menu'] }}</button>
</div>
@endforeach
</div>
@if ($simulated !== [])
<div class="block">
<div class="block-head"><h2>Only imitated in this demo</h2><span class="tag" data-label="simulated">Simulated</span></div>
<ul class="list">
@foreach ($simulated as $id => $feature)
<li data-feature="{{ $id }}" data-part="{{ $id }}">{{ $feature }}</li>
@endforeach
</ul>
</div>
@endif
</section>
@foreach ($screens as $id => $screen)
<section id="{{ $id }}" class="screen" data-screen="{{ $id }}" data-part="{{ $id }}" hidden="hidden">
<h1 tabindex="-1">{{ $screen['heading'] }}</h1>
<p class="intro">{{ $screen['intro'] }}</p>
@foreach ($screen['blocks'] as $block)
<div class="block" id="{{ $block['id'] }}" data-kind="{{ $block['kind'] }}">
<div class="block-head"><h2>{{ $block['title'] }}</h2>@if ($block['kind'] === 'form')<span class="tag" data-label="simulated">Simulated form</span>@else<span class="tag" data-label="sample">Sample data</span>@endif</div>
@include('demo::blocks.'.$block['kind'])
</div>
@endforeach
@foreach ($screen['workflows'] as $workflowId => $workflow)
@include('demo::workflow')
@endforeach
</section>
@endforeach
</main>
</div>
<footer>Demo made by <strong data-made-by="name">{{ $madeBy }}</strong>. All names, numbers and entries are samples.</footer>
<p class="notice" role="status" data-notice="message"></p>
<script>{!! $script !!}</script>
</body>
</html>
