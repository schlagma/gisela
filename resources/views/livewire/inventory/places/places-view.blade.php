<div class="px-6 pt-6 sm:px-8 overflow-y-auto h-full">
    <div class="space-y-12">
        <div class="pb-12">
            <flux:heading size="xl">{{ $place->title }}</flux:heading>

            @canany(['admin', 'hv'], Auth::user())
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
                        <div id="map" class="z-10 h-[15rem]"></div>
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
    const map = new L.Map("map").setView([{{ $place->latitude }}, {{ $place->longitude }}], 14);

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

    new L.Marker(
        [{{ $place->latitude }}, {{ $place->longitude }}],
        { alt: "{{ $place->title }}", icon: markerIcon }
    ).addTo(map);
</script>
@endscript