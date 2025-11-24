<div class="px-6 pt-6 sm:px-8 overflow-y-auto h-full">
    <div class="flex flex-col h-full">
        <div class="space-y-12">
            <div class="pb-12">
                <flux:heading size="xl">{{ __('inventory.addPlace') }}</flux:heading>

                <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-4 xl:grid-cols-2">
                    <div class="space-y-6">
                        <flux:field>
                            <flux:label for="name">{{ __('inventory.title') }}</flux:label>
                            <flux:input type="text" wire:model="title" autofocus />
                        </flux:field>

                        <flux:field>
                            <flux:label for="description">{{ __('inventory.description') }}</flux:label>
                            <flux:textarea wire:model="description" />
                        </flux:field>
                    </div>
                    <div>
                        <flux:label>{{ __('inventory.map') }}</flux:label>
                        <div id="map" class="z-10 h-[15rem]"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="py-6 -mx-8 mt-auto px-8 flex items-center justify-end gap-x-4 border-t border-zinc-200 dark:border-zinc-900 bg-zinc-100 dark:bg-zinc-800">
            <flux:button icon="ban" wire:navigate href="{{ url()->previous() }}">
                {{ __('common.cancel') }}
            </flux:button>
            <flux:button variant="primary" icon="save" wire:click="$js.save">
                {{ __('common.add') }}
            </flux:button>
        </div>
    </div>
</div>

@script
<script>
    const map = new L.Map("map").setView([{{ $latitude }}, {{ $longitude }}], 14);

    const tiles = new L.TileLayer("{{ Config::get('app.map_tiles') }}", {
        minZoom: 12,
        maxZoom: 18,
        attribution: "{!! Config::get('app.map_notice') !!}",
    }).addTo(map);

    const markerIcon = new L.Icon({
        iconUrl: '/build/assets/images/marker-icon-2x.png',
        shadowUrl: '/build/assets/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    let marker = new L.Marker([{{ $latitude }}, {{ $longitude }}], { draggable: 'true', icon: markerIcon }).addTo(map);

    $js('save', () => {
        let markerCoordinates = marker.getLatLng();
        $wire.latitude = markerCoordinates.lat.toFixed(6);
        $wire.longitude = markerCoordinates.lng.toFixed(6);
        $wire.save();
    })
</script>
@endscript