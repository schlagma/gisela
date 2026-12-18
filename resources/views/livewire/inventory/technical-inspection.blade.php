<div class="p-6 sm:px-8 overflow-y-auto flex flex-col h-full" x-data="{ action: '' }">
    <div class="space-y-8">
        <div class="space-y-4">
            <flux:heading size="xl">{{ __('inventory.technicalInspection') }}</flux:heading>
            <flux:text class="text-base">{{ __('inventory.technicalInspectionIntro') }}</flux:text>
        </div>

        <div class="border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden" x-data="{ expanded: false }">
            <button class="bg-zinc-100 dark:bg-zinc-800 px-4 py-3 font-semibold flex w-full cursor-pointer" @click="expanded = !expanded">
                <flux:icon name="funnel" class="mr-3 text-zinc-500 dark:text-white/80" />
                <span>{{ __('inventory.filterResults') }}</span>
                <flux:icon name="chevron-down" class="ml-auto text-zinc-500 dark:text-white/80" x-show="!expanded" />
                <flux:icon name="chevron-up" class="ml-auto text-zinc-500 dark:text-white/80" x-show="expanded" />
            </button>
        
            <div class="grid sm:grid-cols-2 gap-6 px-4 pt-3 pb-4 border-t border-zinc-200 dark:border-zinc-700" x-show="expanded" x-collapse>
                <flux:field>
                    <flux:label>{{ __('inventory.inventoryNumber') }}</flux:label>
                    <flux:input type="number" icon="search" wire:model.live="itemID" clearable />
                </flux:field>
                <div>
                    <flux:input icon="search" label="{{ __('inventory.title') }}" wire:model.live="title" clearable />
                </div>
            </div>
        </div>

        @if(count($items) > 0)
            <flux:table>
                <flux:table.columns>
                    <flux:table.column class="min-w-[6.5rem]" sortable :sorted="$this->currentSort() === 'id'" :direction="$sortDirection" wire:click="sort('id')">{{ __('inventory.inventoryNumberShort') }}</flux:table.column>
                    <flux:table.column class="min-w-[12rem]" sortable :sorted="$this->currentSort() === 'title'" :direction="$sortDirection" wire:click="sort('title')">{{ __('inventory.title') }}</flux:table.column>
                    <flux:table.column class="min-w-[10rem]" sortable :sorted="$this->currentSort() === 'place'" :direction="$sortDirection" wire:click="sort('place')">{{ __('inventory.place') }}</flux:table.column>
                    <flux:table.column class="min-w-[10rem]" sortable :sorted="$this->currentSort() === 'group'" :direction="$sortDirection" wire:click="sort('group')">{{ __('inventory.group') }}</flux:table.column>
                    <flux:table.column class="min-w-[12.5rem]" sortable :sorted="$this->currentSort() === 'inspection'" :direction="$sortDirection" wire:click="sort('inspection')">{{ __('inventory.technicalInspection') }}</flux:table.column>
                    <flux:table.column><span class="sr-only">{{ __('inventory.options') }}</span></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($items as $item)
                        <flux:table.row>
                            <flux:table.cell>{{ $item->id }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:link wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}">{{ $item->title }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:link wire:navigate href="{{ route('places-view', ['id' => $item->place]) }}">{{ $item->place_title }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:link wire:navigate href="{{ route('groups-view', ['id' => $item->group]) }}">{{ $item->group_title }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell>{{ \Carbon\Carbon::parse($item->next_technical_inspection)->format('Y-m-d') }}</flux:table.cell>
                            <flux:table.cell class="flex justify-end gap-2">
                                <flux:button
                                    size="sm"
                                    variant="primary"
                                    icon="eye"
                                    wire:navigate
                                    href="{{ route('items-view', ['id' => $item->id]) }}"
                                >
                                    {{ __('common.view') }}
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            <div class="pagination -mt-8">
                <flux:pagination :paginator="$items" />
            </div>
        @else
            <flux:callout variant="warning" icon="exclamation-circle" heading="{{ __('inventory.noSearchResults') }}" />
        @endif
    </div>
</div>