<div class="px-6 pt-6 sm:px-8 sm:pt-8 overflow-y-auto h-full">
    <div class="space-y-12">
        <div class="pb-12">
            <h1 class="text-2xl font-semibold leading-6 text-zinc-800 dark:text-white">{{ $place->title }}</h1>

            <div class="mt-6 flex gap-2">
                @canany(['admin', 'hv'], Auth::user())
                    <flux:button icon="pencil" wire:navigate href="{{ route('places-edit', ['id' => $place->id]) }}">
                        {{ __('common.edit') }}
                    </flux:button>
                @endcanany
            </div>

            <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-4 xl:grid-cols-2 text-zinc-800 dark:text-white">
                <div>
                    <div class="border-b border-black/10 dark:border-white/10">
                        @if ($place->description != '')
                        <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                            <div class="pl-1.5 pr-3 pt-2 sm:py-2 font-bold">{{ __('inventory.description') }}</div>
                            <div class="pl-1.5 sm:pl-0 whitespace-pre-wrap py-2">{{ $place->description }}</div>
                        </div>
                        @endif
                    </div>
                </div>
                <div>
                    @if ($place->latitude != '' && $place->longitude != '')
                    <div id="map" class="z-10"></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@assets
<link rel="stylesheet" href="/libs/leaflet/leaflet.css">
<script src="/libs/leaflet/leaflet.js"></script>
@endassets

@script
<script>
    const map = new L.Map("map").setView([{{ $place->latitude }}, {{ $place->longitude }}], 15);

    const tiles = new L.TileLayer("{{ Config::get('app.map_tiles') }}", {
        minZoom: 12,
        maxZoom: 18,
        attribution: "{!! Config::get('app.map_notice') !!}",
    }).addTo(map);

    L.marker([{{ $place->latitude }}, {{ $place->longitude }}]).addTo(map);
</script>
@endscript