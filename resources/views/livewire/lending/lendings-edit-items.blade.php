<div class="px-6 pt-6 sm:px-8 flex flex-col w-full h-full space-y-8">
    <div>
        <flux:heading size="xl">{{ __('lending.editItems') }}</flux:heading>
    </div>
    @if ($lending->hasPendingApprovals())
        <flux:callout variant="warning" icon="circle-alert" heading="{{ __('lending.changesResetApprovals') }}" />
    @endif
    <div>
        <flux:table>
            <flux:table.columns>
                <flux:table.column></flux:table.column>
                <flux:table.column>{{ __('inventory.inventoryNumberShort')}}</flux:table.column>
                <flux:table.column>{{ __('inventory.title') }}</flux:table.column>
                <flux:table.column>{{ __('inventory.place') }}</flux:table.column>
                <flux:table.column>{{ __('inventory.number') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach($items as $index => $item)
                <flux:table.row>
                    <flux:table.cell class="w-[4rem] !pr-0" aria-hidden="true">
                        @if($pictures[$index])
                            <img src="{{ $pictures[$index] }}" class="size-[3.5rem] border border-zinc-300 dark:border-zinc-700 rounded-md">
                        @else
                            <div class="size-[3.5rem] bg-zinc-200 dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 rounded-md flex">
                                <flux:icon.image class="text-zinc-400 dark:text-zinc-500 size-8 m-auto" />
                            </div>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="w-[9rem] min-w-[9rem]">{{ $item->id }}</flux:table.cell>
                    <flux:table.cell class="min-w-[10rem]">
                        <flux:link wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}">{{ $item->title }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell class="min-w-[10rem]">
                        <flux:link wire:navigate href="{{ route('places-view', ['id' => $item->place_id]) }}">{{ $item->place_title }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell class="!w-[8rem]">
                        <flux:input
                            type="number"
                            wire:model="items.{{ $index }}.number"
                            min="1"
                            max="{{ $item->max_number }}"
                            :disabled="$item->max_number < 2"
                        />
                    </flux:table.cell>
                    <flux:table.cell class="w-[3.5rem]">
                        <div class="flex items-center justify-end">
                            <flux:button icon="trash-2" wire:click="prepareRemoveItem({{ $item->id }})" title="{{ __('common.remove') }}" />
                        </div>
                    </flux:table.cell>
                </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </div>

    <div class="mt-6 flex flex-col sm:flex-row gap-2">
        <flux:pillbox wire:model="selectedItems" multiple searchable placeholder="{{ __('inventory.selectItems') }}">
            @foreach($selectableItems as $item)
                <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }} ({{ $item->id }})</flux:pillbox.option>
            @endforeach
        </flux:pillbox>
        <flux:button
            variant="primary"
            icon="plus"
            wire:click="addItems"
            title="{{ __('common.add') }}"
        />
    </div>

    <x-page-footer>
        <flux:button icon="ban" wire:navigate href="{{ route('lending-view', ['id' => $id]) }}">
            {{ __('common.cancel') }}
        </flux:button>
        <flux:button variant="primary" icon="save" wire:click="save">
            {{ __('common.save') }}
        </flux:button>
    </x-page-footer>

    <x-confirm-modal
        name="remove-item"
        :heading="__('lending.removeItem')"
        :question="__('lending.removeItemDialogQuestion', ['item' => $itemToRemoveTitle])"
        :button="__('common.remove')"
        action="removeItem({{ $itemToRemoveId }})"
    />
</div>
