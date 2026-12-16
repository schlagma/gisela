<div class="p-6 sm:px-8 overflow-y-auto dark:text-white h-full">
    <flux:heading size="xl">{{ $item->title }}</flux:heading>
    <div class="mt-6 flex flex-wrap gap-2">
        @if($item->borrowable && !$item->date_of_retirement)
            <flux:button
                variant="primary"
                icon="shopping-cart"
                wire:click="addToCart"
                class="cursor-pointer"
            >
                {{ __('inventory.borrow') }}
            </flux:button>
        @endif
        <flux:button wire:click="exportPdf()" icon="file-text" class="cursor-pointer">PDF</flux:button>
        @can('update', $record)
            <flux:button icon="pencil" wire:navigate href="{{ route('items-edit', ['id' => $item->id]) }}">
                {{ __('common.edit') }}
            </flux:button>
        @endcan
        @can('retire', $record)
            @if(!$item->date_of_retirement)
                <flux:modal.trigger name="retire-item">
                    <flux:button icon="trash-2" class="cursor-pointer">
                        {{ __('inventory.retire') }}
                    </flux:button>
                </flux:modal.trigger>
            @endif
        @endcan
    </div>
    <div @class([
        'grid gap-8 mt-8',
        'md:grid-cols-[1fr_18rem] xl:grid-cols-[1fr_23rem] 2xl:grid-cols-[1fr_28rem]' => count($pictures) > 0 || count($attachments) > 0,
        'md:grid-cols-[1fr_auto]' => count($pictures) === 0 && count($attachments) === 0,
    ])>
        <div>
            <div class="border-b border-black/10 dark:border-white/10">
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.inventoryNumber') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ Number::format($item->id, locale: app()->getLocale()) }}</div>
                </div>
                @if ($item->description != '')
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.description') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 space-y-2 legal">{!! $item->description !!}</div>
                </div>
                @endif
                @if ($item->condition != '')
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.condition') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 space-y-2 legal">{!! $item->condition !!}</div>
                </div>
                @endif
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.category') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ $item->category }}</div>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.place') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
                        <flux:link wire:navigate href="{{ route('places-view', ['id' => $item->place_id]) }}">{{ $item->place }}</flux:link>
                    </div>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.group') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
                        <flux:link wire:navigate href="{{ route('groups-view', ['id' => $item->group_id]) }}">{{ $item->group }}</flux:link>
                    </div>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.number') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ Number::format($item->number, locale: app()->getLocale()) }}</div>
                </div>
                @if ($item->date_of_receipt != '')
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.dateOfReceipt') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ $item->date_of_receipt }}</div>
                </div>
                @endif
                @if ($item->date_of_retirement != '')
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.dateOfRetirement') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ $item->date_of_retirement }}</div>
                </div>
                @endif
                @if ($item->date_of_accounting != '')
                <div v-if="item.dateOfAccounting != ''" class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.dateOfAccounting') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ $item->date_of_accounting }}</div>
                </div>
                @endif
                @if ($item->acquisition_cost)
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.acquisitionCost') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ Number::currency($item->acquisition_cost, in: 'EUR', locale: app()->getLocale()) }}</div>
                </div>
                @endif
                @if (count(json_decode($item->project)) > 0)
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.project') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 flex gap-2">@foreach(json_decode($item->project) as $project)<flux:button size="sm" icon="external-link" href="{{ Config::get('app.project_base_url') }}{{ $project }}" target="_blank">{{ $project }}</flux:button>@endforeach</div>
                </div>
                @endif
                @if (count(json_decode($item->receipt)) > 0)
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.receipt') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 flex gap-2">@foreach(json_decode($item->receipt) as $receipt)<flux:button size="sm" icon="external-link" href="{{ Config::get('app.receipt_base_url') }}{{ $receipt }}" target="_blank">{{ $receipt }}</flux:button>@endforeach</div>
                </div>
                @endif
                @if ($item->supplier != "")
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.supplier') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ $item->supplier }}</div>
                </div>
                @endif
                @if ($item->guarantee_until != "")
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.guaranteeUntil') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ $item->guarantee_until }}</div>
                </div>
                @endif
                @if ($item->next_technical_inspection != "")
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.nextTechnicalInspection') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">{{ $item->next_technical_inspection }}</div>
                </div>
                @endif
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.borrowable') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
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
                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                    <div class="py-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.partOf') }}</div>
                    <div class="sm:pt-3 pb-3 sm:px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
                        <flux:link wire:navigate href="{{ route('items-view', ['id' => $item->parent_item]) }}">{{ $parentItem->title }} ({{ $item->parent_item }})</flux:link>
                    </div>
                </div>
                @endif
            </div>
        </div>
        <div class="flex flex-col md:flex-row md:items-start gap-3">
            <div class="flex-1 min-w-0 space-y-6">
                @if(count($pictures) > 1)
                    <flux:carousel snap="mandatory" indicators aria-label="{{ __('inventory.images') }}">
                        @foreach($pictures as $index => $picture)
                            <flux:carousel.slide class="w-full" wire:key="picture-{{ $picture['filename'] }}">
                                <img
                                    src="{{ $picture['url'] }}"
                                    class="w-full rounded-lg border border-black/10 dark:border-white/10"
                                    alt="{{ $item->title . ' (' . $index + 1 . '/' . count($pictures) . ')' }}"
                                />
                            </flux:carousel.slide>
                        @endforeach
                    </flux:carousel>
                @elseif(count($pictures) === 1)
                    <img class="w-full rounded-lg border border-black/10 dark:border-white/10" src="{{ $pictures[0]['url'] }}" alt="{{ $item->title }}" />
                @endif

                @if(count($attachments) > 0)
                    <div class="flex flex-col gap-3 mt-8">
                        @foreach($attachments as $file)
                            <button
                                wire:click="downloadAttachment('{{ $file->filename }}')"
                                class="flex items-center cursor-pointer font-medium gap-2 whitespace-nowrap disabled:opacity-75 dark:disabled:opacity-75 disabled:cursor-default disabled:pointer-events-none h-10 text-sm rounded-lg ps-3 pe-4 inline-flex  bg-white hover:bg-zinc-50 dark:bg-zinc-700 dark:hover:bg-zinc-600/75 text-zinc-800 dark:text-white border border-zinc-200 hover:border-zinc-200 border-b-zinc-300/80 dark:border-zinc-600 dark:hover:border-zinc-600 shadow-xs"
                            >
                                <span class="pr-1"><flux:icon.file-text variant="mini" /></span>
                                <span class="flex-1 text-ellipsis overflow-hidden">{{ $file->title }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="flex md:flex-col gap-2 max-md:order-first not-has-[button]:hidden">
                @can('update', $record)
                    <livewire:inventory.items.item-images :id="$item->id" :icon-only="true" />
                    <livewire:inventory.items.item-attachments :id="$item->id" :icon-only="true" />
                @endcan
                @if($item->borrowable && !$item->date_of_retirement)
                    <livewire:inventory.items.confirmed-lendings :id="$item->id" />
                @endif
                @can('viewHistory', $record)
                    <flux:modal.trigger name="history">
                        <flux:button icon="history" title="{{ __('common.history') }}" aria-label="{{ __('common.history') }}" />
                    </flux:modal.trigger>
                @endcan
            </div>
        </div>
    </div>

    @can('viewHistory', $record)
        <flux:modal name="history" variant="flyout" class="w-full sm:w-[28rem] p-6!">
            <div class="space-y-8">
                <flux:heading size="lg" class="modal-header">{{ __('common.history') }}</flux:heading>

                <div class="flex flex-col -mt-5 -mb-4 -mx-2 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach($history as $hitem)
                        <div class="flex gap-4 py-2">
                            <div class="flex items-center">
                                @if($hitem->action === 'create')
                                    <flux:icon name="plus" variant="mini" />
                                @elseif($hitem->action === 'add_image')
                                    <flux:icon name="image-plus" variant="mini" />
                                @elseif($hitem->action === 'add_attachment')
                                    <flux:icon name="file-plus-corner" variant="mini" />
                                @elseif($hitem->action === 'remove_image')
                                    <flux:icon name="image-minus" variant="mini" />
                                @elseif($hitem->action === 'remove_attachment')
                                    <flux:icon name="file-minus-corner" variant="mini" />
                                @elseif($hitem->action === 'retire')
                                    <flux:icon name="trash-2" variant="mini" />
                                @else
                                    <flux:icon name="pencil" variant="mini" />
                                @endif
                            </div>
                            <div class="flex-1">
                                <div>
                                    @if($hitem->action === 'create')
                                        <strong>{{ __('common.created') }}</strong>
                                    @elseif($hitem->action === 'add_image')
                                        <strong>{{ __('inventory.imageAdded') }}</strong>
                                    @elseif($hitem->action === 'add_attachment')
                                        <strong>{{ __('inventory.attachmentAdded') }}</strong>
                                    @elseif($hitem->action === 'remove_image')
                                        <strong>{{ __('inventory.imageRemoved') }}</strong>
                                    @elseif($hitem->action === 'remove_attachment')
                                        <strong>{{ __('inventory.attachmentRemoved') }}</strong>
                                    @elseif($hitem->action === 'retire')
                                        <strong>{{ __('inventory.retiredHistory') }}</strong>
                                    @else
                                        <strong>{{ __('common.updated') }}</strong>
                                    @endif
                                </div>
                                <div class="text-sm">{{ $hitem->name }} &middot; {{ \Carbon\Carbon::parse($hitem->date)->format('Y-m-d H:i') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </flux:modal>
    @endcan

    <flux:modal name="retire-item" class="md:w-96">
        <div class="space-y-8">
            <div>
                <flux:heading size="lg" class="modal-header">{{ __('inventory.retire') }}</flux:heading>
                <flux:text class="mt-2">{{ __('inventory.retireItemDialogQuestion', ['item' => $item->title]) }}</flux:text>
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button variant="primary" icon="trash-2" wire:click="retireItem({{ $item->id }})">{{ __('inventory.retire') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
