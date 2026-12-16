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
                    <flux:field>
                        <flux:label>{{ __('inventory.map') }}</flux:label>
                        <div id="map" class="z-10 h-[15rem] md:h-[20.25rem]"></div>
                        <flux:description>{!! config('app.map.nominatim.attribution') !!}</flux:description>
                    </flux:field>
                </div>
            </div>
        </div>

        <x-page-footer>
            <flux:button icon="ban" wire:navigate href="{{ url()->previous() }}">
                {{ __('common.cancel') }}
            </flux:button>
            <flux:button variant="primary" icon="save" wire:click="$js.save">
                {{ __('common.add') }}
            </flux:button>
        </x-page-footer>
    </div>
</div>

@script
<script>
    var map = new maplibregl.Map({
        container: 'map',
        style: "{{ config('app.map.tiles') }}",
        center: [{{ $longitude }}, {{ $latitude }}],
        zoom: 13,
        locale: @js(__('map')),
    });
    map.addControl(new maplibregl.NavigationControl())
    map.addControl(new maplibregl.GeolocateControl({
        positionOptions: { enableHighAccuracy: true },
        trackUserLocation: true,
    }));

    let marker = new maplibregl.Marker({
        color: '#0069a8',
        draggable: true,
    });
    marker.setLngLat([{{ $longitude }}, {{ $latitude }}]);
    marker.addTo(map);

    const geocoderApi = {
        forwardGeocode: async (config) => {
            const features = [];
            try {
                const request =
            `{{ config('app.map.nominatim.search_url') }}?q=${
                config.query
            }&format=geojson&polygon_geojson=1&addressdetails=1`;
                const response = await fetch(request);
                const geojson = await response.json();
                for (const feature of geojson.features) {
                    const center = [
                        feature.bbox[0] +
                    (feature.bbox[2] - feature.bbox[0]) / 2,
                        feature.bbox[1] +
                    (feature.bbox[3] - feature.bbox[1]) / 2
                    ];
                    const point = {
                        type: 'Feature',
                        geometry: {
                            type: 'Point',
                            coordinates: center
                        },
                        place_name: feature.properties.display_name,
                        properties: feature.properties,
                        text: feature.properties.display_name,
                        place_type: ['place'],
                        center
                    };
                    if (features.length < 1) {
                        features.push(point);
                    }
                }
            } catch (e) {
                console.error(`Failed to forwardGeocode with error: ${e}`);
            }

            if (features.length > 0) {
                marker.setLngLat(features[0].geometry.coordinates);
            }

            return {
                features
            };
        }
    };
    map.addControl(
        new MaplibreGeocoder(geocoderApi, {
            maplibregl,
            language: '{{ app()->getLocale() }}',
        }), 'top-left'
    );
    map.getContainer().querySelector('.maplibregl-ctrl-geocoder--button')?.setAttribute('aria-label', @js(__('common.clear')));

    $js('save', () => {
        const lngLat = marker.getLngLat();
        $wire.latitude = lngLat.lat.toFixed(6);
        $wire.longitude = lngLat.lng.toFixed(6);
        $wire.save();
    })
</script>
@endscript