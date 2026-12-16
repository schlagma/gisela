@props(['categories', 'groups', 'expanded' => false])

<div x-data="{ expanded: @js($expanded) }">
    <div class="flex flex-col sm:flex-row sm:items-end gap-3">
        <flux:field class="sm:w-32">
            <flux:label>{{ __('inventory.inventoryNumber') }}</flux:label>
            <flux:input type="number" wire:model.live="itemID" placeholder=" " clearable />
        </flux:field>
        <flux:field class="flex-1">
            <flux:label>{{ __('inventory.searchItems') }}</flux:label>
            <flux:input
                wire:model.live.debounce.250ms="search"
                placeholder="{{ __('inventory.searchItemsPlaceholder') }}"
                clearable
            />
        </flux:field>
        <flux:field class="sm:w-40">
            <flux:label>{{ __('inventory.borrowable') }}</flux:label>
            <flux:select variant="listbox" wire:model.live="borrowable">
                <flux:select.option value="">{{ __('common.all') }}</flux:select.option>
                <flux:select.option value="yes">{{ __('common.yes') }}</flux:select.option>
                <flux:select.option value="no">{{ __('common.no') }}</flux:select.option>
            </flux:select>
        </flux:field>
        <flux:button icon="funnel" x-on:click="expanded = !expanded" x-bind:aria-expanded="expanded" aria-controls="more-filters">
            <span class="flex items-center gap-2">
                <span class="grid text-start *:col-start-1 *:row-start-1">
                    <span x-bind:class="expanded && 'invisible'">{{ __('inventory.moreFilters') }}</span>
                    <span x-bind:class="expanded || 'invisible'" x-cloak>{{ __('inventory.lessFilters') }}</span>
                </span>
                <flux:icon name="chevron-down" variant="micro" class="transition-transform" x-bind:class="expanded && 'rotate-180'" />
            </span>
        </flux:button>
    </div>

    <div id="more-filters" x-show="expanded" x-collapse x-cloak>
        <div class="grid md:grid-cols-2 gap-6 mt-4 p-4 border border-zinc-200 dark:border-zinc-700 rounded-lg">
            <flux:field>
                <flux:label>{{ __('inventory.categories') }}</flux:label>
                <flux:pillbox searchable multiple wire:model.live="category" placeholder="{{ __('inventory.filterByCategory') }}">
                    @foreach($categories as $item)
                        <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }}</flux:pillbox.option>
                    @endforeach
                </flux:pillbox>
            </flux:field>
            <flux:field>
                <flux:label>{{ __('inventory.groups') }}</flux:label>
                <flux:pillbox searchable multiple wire:model.live="group" placeholder="{{ __('inventory.filterByGroup') }}">
                    @foreach($groups as $item)
                        <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }}</flux:pillbox.option>
                    @endforeach
                </flux:pillbox>
            </flux:field>
        </div>
    </div>
</div>
