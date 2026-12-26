{{-- Plain CSS, no build. The time of the file in the address makes browsers take a changed file. --}}
@foreach (['sidebar', 'layout', 'components'] as $sheet)
    <link rel="stylesheet" href="{{ asset("css/admin/{$sheet}.css") }}?v={{ filemtime(public_path("css/admin/{$sheet}.css")) }}" />
@endforeach
<script>
    // Without this the browser stops the form with its own bubble, and the messages under the fields never show.
    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('button, input')

        if (button?.type === 'submit' && button.form) {
            button.form.noValidate = true
        }
    }, true)
</script>
