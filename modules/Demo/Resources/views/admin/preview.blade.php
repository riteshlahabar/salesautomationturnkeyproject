{{-- The page is shrunk to the room there is, so a laptop also shows the real desktop layout. --}}
<x-filament::section :heading="'Preview of version '.$version->version">
    <x-slot name="afterHeader">
        <x-filament::link :href="route('demos.preview', $version)" target="_blank" rel="noopener noreferrer" icon="heroicon-m-arrow-top-right-on-square">
            Open in a new tab
        </x-filament::link>
    </x-slot>

    {{-- wire:ignore keeps the page as it is when this screen refreshes; the key makes a new one for another version. --}}
    <div
        wire:ignore
        wire:key="preview-{{ $version->public_id }}"
        class="demo-preview"
        x-data="{
            device: 'desktop',
            sizes: { desktop: [1280, 800], tablet: [768, 1000], phone: [390, 844] },
            room: 0,
            get size() { return this.sizes[this.device] },
            get scale() { return Math.min(1, (this.room || 1) / this.size[0]) },
        }"
        x-init="new ResizeObserver(() => room = $refs.room.clientWidth).observe($refs.room)"
    >
        <x-filament::tabs label="Screen size">
            @foreach (['desktop' => 'Desktop', 'tablet' => 'Tablet', 'phone' => 'Phone'] as $device => $label)
                <x-filament::tabs.item
                    :alpine-active="'device === \''.$device.'\''"
                    :icon="['desktop' => 'heroicon-m-computer-desktop', 'tablet' => 'heroicon-m-device-tablet', 'phone' => 'heroicon-m-device-phone-mobile'][$device]"
                    x-on:click="device = '{{ $device }}'"
                    x-bind:aria-pressed="device === '{{ $device }}'"
                >{{ $label }}</x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        <div x-ref="room">
            <div class="demo-screen" x-bind:style="{ width: size[0] * scale + 'px', height: size[1] * scale + 'px' }">
                {{-- No "allow-same-origin": the demo must never reach this app, its session or its pages. --}}
                <iframe
                    src="{{ route('demos.preview', $version) }}"
                    title="Preview of the demo"
                    sandbox="allow-scripts"
                    referrerpolicy="no-referrer"
                    x-bind:style="{ width: size[0] + 'px', height: size[1] + 'px', transform: 'scale(' + scale + ')' }"
                ></iframe>
            </div>
        </div>
    </div>
</x-filament::section>

<style>
    .demo-preview { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; }
    .demo-screen { box-sizing: content-box; max-width: 100%; margin-inline: auto; overflow: hidden; border-radius: 0.5rem; box-shadow: 0 0 0 1px color-mix(in oklab, currentColor 25%, transparent); }
    .demo-screen iframe { display: block; max-width: none; border: 0; background: #fff; transform-origin: 0 0; }
</style>
