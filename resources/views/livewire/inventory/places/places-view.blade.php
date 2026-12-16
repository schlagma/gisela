<div class="px-6 pt-6 sm:px-8 overflow-y-auto h-full">
    <div class="space-y-12">
        <div class="pb-12">
            <flux:heading size="xl">{{ $place->title }}</flux:heading>

            @canany(['places.update', 'places.delete'])
                <div class="mt-6 flex gap-2">
                    <flux:button icon="pencil" wire:navigate href="{{ route('places-edit', ['id' => $place->id]) }}">
                        {{ __('common.edit') }}
                    </flux:button>
                    <flux:button
                        icon="trash-2"
                        wire:click="checkUsage"
                    >
                        {{ __('common.delete') }}
                    </flux:button>
                </div>
            @endcanany

            <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-4 xl:grid-cols-2 text-zinc-800 dark:text-white">
                <div>
                    <div class="border-b border-black/10 dark:border-white/10">
                        @if ($place->description != '')
                        <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                            <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.description') }}</div>
                            <div class="sm:pt-3 pb-3 sm:pl-3 pr-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 whitespace-pre-wrap">{{ $place->description }}</div>
                        </div>
                        @endif
                    </div>
                </div>
                <div>
                    @if ($place->latitude != '' && $place->longitude != '')
                        <div wire:ignore id="map" class="h-[16rem]"></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-place-check-usage-modal :items="$items" :placeTitle="$place->title" />

    <flux:modal name="delete" class="md:w-96">
        <div class="space-y-6">
            <flux:heading size="lg" class="modal-header">{{ __('common.delete') }}</flux:heading>

            <div class="overflow-y-auto">
                <flux:text class="mb-6">{{ __('inventory.deletePlaceDialogQuestion', ['place' => $place->title]) }}</flux:text>
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button variant="primary" icon="trash-2" wire:click="delete">{{ __('common.delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>

@script
<script>
    var map = new maplibregl.Map({
        container: 'map',
        style: "{{ config('app.map.tiles') }}",
        center: [{{ $place->longitude }}, {{ $place->latitude }}],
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
    });
    marker.setLngLat([{{ $place->longitude }}, {{ $place->latitude }}]);
    marker.addTo(map);
</script>
@endscript
