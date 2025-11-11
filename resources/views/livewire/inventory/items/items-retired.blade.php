<div class="p-6 sm:px-8 h-full space-y-8">
    <div class="xl:flex">
        <div>
            <flux:heading size="xl">{{ __('inventory.retiredItems') }}</flux:heading>
        </div>
        <div class="xl:ml-auto">
            <flux:button icon="square-arrow-left" wire:navigate href="{{ route('items-index') }}">
                {{ __('common.back') }}
            </flux:button>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <flux:field>
            <flux:label>{{ __('inventory.inventoryNumber') }}</flux:label>
            <flux:input icon="search" wire:model.live="itemID" clearable />
        </flux:field>
        <div>
            <flux:input icon="search" label="{{ __('inventory.title') }}" wire:model.live="title" clearable />
        </div>
        <div>
            <flux:input icon="search" label="{{ __('inventory.description') }}" wire:model.live="description" clearable />
        </div>
        <flux:field>
            <flux:label>{{ __('inventory.borrowable') }}</flux:select>
            <flux:select
                variant="listbox"
                wire:model.change="borrowable"
                icon="hand-helping"
            >
                <flux:select.option value="">egal</flux:select.option>
                <flux:select.option value="yes">{{ __('common.yes') }}</flux:select.option>
                <flux:select.option value="no">{{ __('common.no') }}</flux:select.option>
            </flux:select>
        </flux:field>
        <flux:field class="sm:col-span-2">
            <flux:label>{{ __('inventory.categories') }}</flux:label>
            <flux:pillbox
                searchable
                multiple
                wire:model.live="category"
                placeholder="{{ __('inventory.filterByCategory') }}"
            >
                @foreach($categories as $item)
                    <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }}</flux:pillbox.option>
                @endforeach
            </flux:pillbox>
        </flux:field>
        <flux:field class="sm:col-span-2 lg:col-span-3 xl:col-span-2">
            <flux:label>{{ __('inventory.groups') }}</flux:label>
            <flux:pillbox
                searchable
                multiple
                wire:model.live="group"
                placeholder="{{ __('inventory.filterByGroup') }}"
            >
                @foreach($groups as $item)
                    <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }}</flux:pillbox.option>
                @endforeach
            </flux:pillbox>
        </flux:field>
    </div>
    <div>
        @if (count($items) > 0)
            <flux:table>
                <flux:table.columns>
                        <flux:table.column>{{ __('inventory.inventoryNumberShort') }}</flux:table.column>
                        <flux:table.column>{{ __('inventory.title') }}</flux:table.column>
                        <flux:table.column>{{ __('inventory.category') }}</flux:table.column>
                        <flux:table.column>{{ __('inventory.place') }}</flux:table.column>
                        <flux:table.column>{{ __('inventory.group') }}</flux:table.column>
                        <flux:table.column>{{ __('inventory.borrowable') }}</flux:table.column>
                        <flux:table.column>
                            <span class="sr-only">{{ __('common.options') }}</span>
                        </flux:table.column>
                </flux:table.column>
                <flux:table.rows>
                    @foreach ($items as $item)
                        <flux:table.row>
                            <flux:table.cell>{{ $item->id }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:link href="{{ route('items-view', ['id' => $item->id]) }}">{{ $item->title }}</flux:link>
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
                            <flux:table.cell class="whitespace-nowrap text-right">
                                <flux:dropdown>
                                    <flux:button size="sm" icon="ellipsis-vertical" title="{{ __('common.options')" />
                                    <flux:menu>
                                        <flux:menu.item
                                            wire:navigate
                                            href="{{ route('items-view', ['id' => $item->id]) }}"
                                            icon="eye"
                                        >
                                            {{ __('common.view') }}
                                        </flux:menu.item>
                                        @canany(['admin', 'hv'], Auth::user())
                                            <flux:menu.item
                                                wire:navigate
                                                href="{{ route('items-edit', ['id' => $item->id]) }}"
                                                icon="pencil"
                                            >
                                                {{ __('common.edit') }}
                                            </flux:menu.item>
                                            <flux:menu.item
                                                variant="danger"
                                                wire:click="retireItem({{ $item->id }})"
                                                icon="trash-2"
                                            >
                                                {{ __('inventory.retire') }}
                                            </flux:menu.item>
                                        @endcanany
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @else
            <flux:card class="py-4">
                <flux:text class="text-base">{{ __('inventory.noSearchResults') }}</flux:text>
            </flux:card>
        @endif
    </div>
    <div>
        @if(count($items) > 0){{ $items->links() }}@endif
    </div>
</div>