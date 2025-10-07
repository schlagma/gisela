<div class="p-6 sm:px-8 overflow-y-auto dark:text-white h-full">
    <flux:heading size="xl">{{ $item->title }}</flux:heading>
    <div class="mt-6 flex gap-2">
        @if ($item->borrowable)
            <flux:button variant="primary" icon="shopping-cart" wire:click="addToCart({{ $item->id }})">
                {{ __('inventory.borrow') }}
            </flux:button>
        @endif
        <flux:button wire:click="exportPdf()" icon="file-text">PDF</flux:button>
        @canany(['admin', 'hv'], Auth::user())
            <flux:button icon="pencil" wire:navigate href="{{ route('items-edit', ['id' => $item->id]) }}">
                {{ __('common.edit') }}
            </flux:button>
            <flux:button icon="trash-2" wire:click="retireItem({{ $item->id }})">
                {{ __('inventory.retire') }}
            </flux:button>
        @endcanany
    </div>
    <div class="grid md:grid-cols-[1fr_10rem] xl:grid-cols-[1fr_20rem] 2xl:grid-cols-[1fr_30rem] gap-6 mt-8">
        <div>
            <div class="border-b border-black/10 dark:border-white/10">
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.inventoryNumber') }}</div>
                    <div class="allow-line-breaks py-2">{{ $item->id }}</div>
                </div>
                @if ($item->description != '')
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('common.description') }}</div>
                    <div class="allow-line-breaks py-2">{!! $item->description !!}</div>
                </div>
                @endif
                @if ($item->condition != '')
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.condition') }}</div>
                    <div class="allow-line-breaks py-2">{{ $item->condition }}</div>
                </div>
                @endif
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.category') }}</div>
                    <div class="py-2">{{ $item->category }}</div>
                </div>
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.place') }}</div>
                    <div class="py-2">
                        <flux:link wire:navigate href="{{ route('places-view', ['id' => $item->place_id]) }}">{{ $item->place }}</flux:link>
                    </div>
                </div>
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.group') }}</div>
                    <div class="py-2">
                        <flux:link wire:navigate href="{{ route('groups-view', ['id' => $item->group_id]) }}">{{ $item->group }}</flux:link>
                    </div>
                </div>
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.number') }}</div>
                    <div class="py-2">{{ $item->number }}</div>
                </div>
                @if ($item->date_of_receipt != '')
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.dateOfReceipt') }}</div>
                    <div class="py-2">{{ $item->date_of_receipt }}</div>
                </div>
                @endif
                @if ($item->date_of_retirement != '')
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.dateOfRetirement') }}</div>
                    <div class="py-2">{{ $item->date_of_retirement }}</div>
                </div>
                @endif
                @if ($item->date_of_accounting != '')
                <div v-if="item.dateOfAccounting != ''" class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.dateOfAccounting') }}</div>
                    <div class="py-2">{{ $item->date_of_accounting }}</div>
                </div>
                @endif
                @if ($item->acquisition_cost)
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.acquisitionCost') }}</div>
                    <div class="py-2">{{ $item->acquisition_cost }} €</div>
                </div>
                @endif
                @if (count(json_decode($item->project)) > 0)
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.project') }}</div>
                    <div class="py-2 flex gap-2">@foreach(json_decode($item->project) as $project)<flux:button size="sm" href="{{ Config::get('app.project_base_url') }}{{ $project }}" target="_blank">{{ $project }}</flux:button>@endforeach</div>
                </div>
                @endif
                @if (count(json_decode($item->receipt)) > 0)
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.receipt') }}</div>
                    <div class="py-2 flex gap-2">@foreach(json_decode($item->receipt) as $receipt)<flux:button size="sm" href="{{ Config::get('app.receipt_base_url') }}{{ $receipt }}" target="_blank">{{ $receipt }}</flux:button>@endforeach</div>
                </div>
                @endif
                @if ($item->supplier != "")
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.supplier') }}</div>
                    <div class="py-2">{{ $item->supplier }}</div>
                </div>
                @endif
                @if ($item->guarantee_until != "")
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.guaranteeUntil') }}</div>
                    <div class="py-2">{{ $item->guarantee_until }}</div>
                </div>
                @endif
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.borrowable') }}</div>
                    <div class="py-2">
                        @if($item->borrowable)
                            <flux:icon name="check" class="text-green-600 dark:text-green-500" />
                            <span class="sr-only">{{ __('common.yes') }}</span>
                        @else
                            <flux:icon name="x" class="text-red-600 dark:text-red-300" />
                            <span class="sr-only">{{ __('common.no') }}</span>
                        @endif
                    </div>
                </div>
                @if ($item->parent_item != "")
                <div class="grid grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="pl-1.5 pr-3 py-2 font-semibold">{{ __('inventory.partOf') }}</div>
                    <div class="py-2">
                        <flux:link wire:navigate href="{{ route('items-view', ['id' => $item->parent_item]) }}">{{ $parentItem->title }} ({{ $item->parent_item }})</flux:link>
                    </div>
                </div>
                @endif
            </div>
        </div>
        <div class="space-y-6">
            @if ($imageUrl)
            <div>
                <img class="w-full rounded-md border border-black/10 dark:border-white/10" src="{{ $imageUrl }}" />
            </div>
            @endif

            @if ($item->latitude != '' && $item->longitude != '')
                <div id="map" class="z-10"></div>
            @endif

            <div class="grid gap-3">
                @foreach ($attachments as $attachment)
                <a target="_blank" class="btn-neutral">
                    <div>
                        <flux:icon.file-text class="size-5" />
                    </div>
                    <div>{{ $attachment->title }}</div>
                </a>
                @endforeach
            </div>
        </div>
    </div>
        @if($item->borrowable)
            <div class="grid md:grid-cols-[1fr_10rem] xl:grid-cols-[1fr_20rem] 2xl:grid-cols-[1fr_30rem] gap-6 mt-8">
                <fieldset>
                    <legend class="text-xl mb-4">Bestätigte Ausleihen</legend>
                    <div id="calendar" class="px-4 pb-4"></div>
                </fieldset>
            </div>
        @endif
</div>

@script
<script>
    const map = new L.Map("map").setView([{{ $item->latitude }}, {{ $item->longitude }}], 15);

    const tiles = new L.TileLayer("{{ Config::get('app.map_tiles') }}", {
        minZoom: 12,
        maxZoom: 18,
        attribution: "{!! Config::get('app.map_notice') !!}",
    }).addTo(map);

    new L.Marker([{{ $item->latitude }}, {{ $item->longitude }}]).addTo(map);

    const calendarEl = document.getElementById('calendar');
    const calendar = new Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        timeFormat: 'H(:mm)',
        locales: ['de', 'en'],
        firstDay: 1,
        events: @json($lendings),
    });
    calendar.render();
</script>
@endscript
