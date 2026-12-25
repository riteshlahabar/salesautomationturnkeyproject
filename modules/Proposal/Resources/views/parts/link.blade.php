{{-- Not a link to click: opening it here would count as a visit of the client. --}}
<div class="proposal-link" x-data="{ copied: false }">
    <label for="proposal-link">Private link of the client</label>
    <input id="proposal-link" x-ref="link" type="text" readonly value="{{ $url }}" x-on:focus="$el.select()">
    <x-filament::button
        size="sm"
        color="gray"
        icon="heroicon-o-clipboard-document"
        x-on:click="$refs.link.select(); navigator.clipboard ? navigator.clipboard.writeText($refs.link.value) : document.execCommand('copy'); copied = true; setTimeout(() => copied = false, 2000)"
    >
        <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
    </x-filament::button>
</div>
