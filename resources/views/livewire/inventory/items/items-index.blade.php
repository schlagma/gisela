<div class="p-6 sm:px-8">
    <div class="space-y-8">
        <div class="flex flex-col md:flex-row">
            <div>
                <flux:heading size="xl">{{ __('inventory.inventoryTitle') }}</flux:heading>
            </div>
            <div class="flex flex-col xl:flex-row mt-4 md:mt-0 md:ml-auto gap-2">
                @can('items.create')
                    <flux:button
                        wire:navigate
                        href="{{ route('items-add') }}"
                        variant="primary"
                        icon="plus"
                    >
                        {{ __('inventory.addItem') }}
                    </flux:button>
                @endcan
            </div>
        </div>

        <flux:navbar class="border-b border-zinc-200 dark:border-zinc-700 mb-6 -mt-4 overflow-x-auto">
            <flux:navbar.item wire:navigate href="{{ route('items-index') }}" icon="box">{{ __('inventory.items') }}</flux:navbar.item>
            <flux:navbar.item wire:navigate href="{{ route('items-retired') }}" icon="trash-2">{{ __('inventory.retiredItems') }}</flux:navbar.item>
        </flux:navbar>

        <x-item-filters :$categories :$groups :expanded="$category || $group" />

        @if(count($items) > 0)
            <flux:table>
                <flux:table.columns>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'id'" :direction="$sortDirection" wire:click="sort('id')">{{ __('inventory.inventoryNumberShort') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'title'" :direction="$sortDirection" wire:click="sort('title')">{{ __('inventory.title') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'category'" :direction="$sortDirection" wire:click="sort('category')">{{ __('inventory.category') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'place'" :direction="$sortDirection" wire:click="sort('place')">{{ __('inventory.place') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'group'" :direction="$sortDirection" wire:click="sort('group')">{{ __('inventory.group') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'borrowable'" :direction="$sortDirection" wire:click="sort('borrowable')">{{ __('inventory.borrowable') }}</flux:table.column>
                    <flux:table.column>
                        <span class="sr-only">{{ __('common.options') }}</span>
                    </flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach($items as $item)
                        <flux:table.row>
                            <flux:table.cell>{{ $item->id }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:link wire:navigate wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}">{{ $item->title }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell>{{ $item->category }}</flux:table.cell>
                            <flux:table.cell>{{ $item->place }}</flux:table.cell>
                            <flux:table.cell>{{ $item->group }}</flux:table.cell>
                            <flux:table.cell>
                                @if($item->borrowable)
                                    <flux:icon name="check" class="text-green-600 dark:text-green-500" />
                                    <span class="sr-only">{{ __('inventory.borrowable') }}</span>
                                @else
                                    <flux:icon name="x" class="text-red-600 dark:text-red-300" />
                                    <span class="sr-only">{{ __('inventory.notBorrowable') }}</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="flex justify-end gap-2">
                                @if($item->borrowable)
                                    <flux:button
                                        size="sm"
                                        variant="primary"
                                        wire:click="addToCart({{ $item->id }})"
                                        icon="shopping-cart"
                                        title="Ausleihen"
                                    >
                                        {{ __('inventory.borrow') }}
                                    </flux:button>
                                @endif
                                <flux:dropdown>
                                    <flux:button size="sm" icon="ellipsis-vertical" title="{{ __('common.options') }}" />
                                    <flux:menu>
                                        <flux:menu.item
                                            wire:navigate
                                            href="{{ route('items-view', ['id' => $item->id]) }}"
                                            icon="eye"
                                        >
                                            {{ __('common.view') }}
                                        </flux:menu.item>
                                        @can('items.update')
                                            <flux:menu.item
                                                wire:navigate
                                                href="{{ route('items-edit', ['id' => $item->id]) }}"
                                                icon="pencil"
                                            >
                                                {{ __('common.edit') }}
                                            </flux:menu.item>
                                        @endcan
                                        @can('items.retire')
                                            <flux:menu.item
                                                variant="danger"
                                                wire:click="prepareRetireItem({{ $item->id }})"
                                                icon="trash-2"
                                            >
                                                {{ __('inventory.retire') }}
                                            </flux:menu.item>
                                        @endcan
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @else
            <flux:callout variant="warning" icon="exclamation-circle" heading="{{ __('inventory.noSearchResults') }}" />
        @endif

        @if(count($items) > 0)
            <div class="pagination -mt-8">
                <flux:pagination :paginator="$items" />
            </div>
        @endif

        {{-- @else
        <div class="flex h-full">
            <div class="flex flex-col m-auto">
                <div class="mx-auto mb-6 text-zinc-500" aria-hidden="true">@svg('mdi-alert-box', 'size-14')</div>
                <p class="text-2xl dark:text-white">{{ __('inventory.noCategoriesPlacesGroupsMessage') }}</p>
            </div>
        </div> --}}
    </div>

    <flux:modal name="retire" class="md:w-96">
        <div class="space-y-6">
            <flux:heading size="lg" class="modal-header">{{ __('inventory.retire') }}</flux:heading>

            <div class="overflow-y-auto">
                <flux:text class="mb-6">{{ __('inventory.retireItemDialogQuestion', ['item' => $itemToRetireTitle]) }}</flux:text>
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button variant="primary" icon="trash-2" wire:click="retireItem">{{ __('inventory.retire') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>