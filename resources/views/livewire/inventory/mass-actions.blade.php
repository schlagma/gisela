<div class="px-6 pt-6 sm:px-8 overflow-y-auto flex flex-col h-full" x-data="{ action: '' }">
    <div class="space-y-8">
        <div class="space-y-4">
            <flux:heading size="xl">{{ __('inventory.massActionsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('inventory.massActionsIntro') }}</flux:text>
        </div>
        
        <div class="flow-root grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
            <flux:field>
                <flux:label>{{ __('inventory.items') }}</flux:label>
                <flux:pillbox searchable multiple wire:model="items" placeholder="{{ __('inventory.selectItems') }}">
                    @foreach($allItems as $item)
                        <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }} ({{ $item->id }})</flux:pillbox.option>
                    @endforeach
                </flux:pillbox>
                <flux:error name="items" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.action') }}</flux:label>
                <flux:select variant="listbox" wire:model.live="action" x-model="action" placeholder="{{ __('inventory.selectAction') }}">
                    <flux:select.option value="category">{{ __('inventory.changeCategory') }}</flux:select.option>
                    <flux:select.option value="place">{{ __('inventory.changePlace') }}</flux:select.option>
                    <flux:select.option value="group">{{ __('inventory.changeGroup') }}</flux:select.option>
                    <flux:select.option value="inspection">{{ __('inventory.nextTechnicalInspection') }}</flux:select.option>
                    <flux:select.option value="borrowability">{{ __('inventory.borrowability') }}</flux:select.option>
                    <flux:select.option value="retirement">{{ __('inventory.retire') }}</flux:select.option>
                </flux:select>
                <flux:error name="action" />
            </flux:field>

            <flux:field x-show="action == 'category'">
                <flux:label>{{ __('inventory.newCategory') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="category" placeholder="{{ __('inventory.selectCategory') }}">
                    @foreach ($categories as $item)
                    <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>
            <flux:field x-show="action == 'place'">
                <flux:label>{{ __('inventory.newPlace') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="place" placeholder="{{ __('inventory.selectPlace') }}">
                    @foreach ($places as $item)
                    <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="place" />
            </flux:field>
            <flux:field x-show="action == 'group'">
                <flux:label>{{ __('inventory.newGroup') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="group" placeholder="{{ __('inventory.selectGroup') }}">
                    @foreach ($groups as $item)
                    <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="group" />
            </flux:field>
            <flux:field x-show="action == 'inspection'">
                <flux:label>{{ __('inventory.nextTechnicalInspection') }}</flux:label>
                <flux:input type="date" wire:model="inspection" />
                <flux:error name="inspection" />
            </flux:field>
            <flux:field x-show="action == 'borrowability'" class="flex flex-col mt-3">
                <flux:label>{{ __('inventory.borrowability') }}</flux:label>
                <flux:switch wire:model="borrowability" />
                <flux:error name="borrowability" />
            </flux:field>
            <flux:field x-show="action == 'retirement'">
                <flux:label for="retirement">{{ __('inventory.dateOfRetirement') }}</flux:label>
                <flux:input type="date" wire:model="retirement" />
                <flux:error name="retirement" />
            </flux:field>
        </div>
    </div>

    <x-page-footer>
        <flux:button icon="ban" wire:navigate href="{{ route('items-index') }}">
            {{ __('common.cancel') }}
        </flux:button>
        <flux:button variant="primary" icon="save" wire:click="confirmSave">
            {{ __('common.apply') }}
        </flux:button>
    </x-page-footer>

    <x-confirm-modal
        name="retire"
        :heading="__('inventory.retire')"
        :question="trans_choice('inventory.retireItemsDialogQuestion', count($items), ['date' => $retirement])"
        :button="__('inventory.retire')"
        action="save"
    />
</div>
