<div class="flex flex-col h-full p-6 sm:px-8 overflow-y-auto">
    <div class="space-y-8">
        <div class="flex flex-col md:flex-row">
            <div>
                <flux:heading size="xl">{{ __('inventory.editItem') }}</flux:heading>
            </div>
            <div class="flex flex-wrap mt-4 md:mt-0 md:ml-auto gap-2">
                <livewire:inventory.items.item-images :id="$item->id" />
                <livewire:inventory.items.item-attachments :id="$item->id" />
                <flux:button icon="eye" wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}">
                    {{ __('common.view') }}
                </flux:button>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
            <flux:field class="col-span-full">
                <flux:label>{{ __('inventory.title') }}</flux:label>
                <flux:input type="text" wire:model="title" autofocus />
                <flux:error name="title" />
            </flux:field>

            <flux:field class="col-span-full xl:col-span-2 2xl:col-span-3">
                <flux:label>{{ __('inventory.description') }}</flux:label>
                <flux:editor
                    toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                    wire:model="description"
                    placeholder="{{ __('inventory.addDescription') }}"
                />
            </flux:field>

            <flux:field class="col-span-full xl:col-span-2 2xl:col-span-2">
                <flux:label>{{ __('inventory.condition') }}</flux:label>
                <flux:editor
                    toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                    wire:model="condition"
                    placeholder="{{ __('inventory.describeCondition') }}"
                />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.group') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="group" placeholder="{{ __('inventory.selectGroup') }}">
                    @foreach ($groups as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.category') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="category" placeholder="{{ __('inventory.selectCategory') }}">
                    @foreach ($categories as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.place') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="place" placeholder="{{ __('inventory.selectPlace') }}">
                    @foreach ($places as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.number') }}</flux:label>
                <flux:input type="number" wire:model="number" />
                <flux:error name="number" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.partOf') }}</flux:label>
                <flux:select variant="listbox" searchable clearable wire:model="partOf" placeholder="{{ __('inventory.selectItem') }}">
                    @foreach($items as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }} ({{ $item->id }})</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.dateOfReceipt') }}</flux:label>
                <flux:input type="date" wire:model="dateOfReceipt" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.dateOfRetirement') }}</flux:label>
                <flux:input type="date" wire:model="dateOfRetirement" />
            </flux:field>

            <flux:field class="md:col-span-2">
                <flux:label>{{ __('inventory.supplier') }}</flux:label>
                <flux:input type="text" wire:model="supplier" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.acquisitionCost') }}</flux:label>
                <flux:input.group>
                    <flux:select variant="listbox" searchable placeholder="{{ __('inventory.selectCurrency') }}" class="max-w-fit">
                        <flux:select.option selected>EUR</flux:select.option>
                    </flux:select>
                    <flux:input
                        type="number"
                        wire:model="acquisitionCost"
                        min="0"
                        step=".01"
                        placeholder="123.45"
                    />
                </flux:input.group>
                <flux:error name="aquisitionCost" />
            </flux:field>

            <flux:field class="md:col-span-2">
                <flux:label badge="{{ __('common.multipleSeparatedByComma') }}">{{ __('inventory.project') }}</flux:label>
                <flux:input placeholder="123,456,789" wire:model="project" />
                <flux:error name="project" />
            </flux:field>

            <flux:field class="md:col-span-2">
                <flux:label badge="{{ __('common.multipleSeparatedByComma') }}">{{ __('inventory.receipt') }}</flux:label>
                <flux:input placeholder="123,456,789" wire:model="receipt" />
                <flux:error name="receipt" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.dateOfAccounting') }}</flux:label>
                <flux:input type="date" wire:model="dateOfAccounting" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.guaranteeUntil') }}</flux:label>
                <flux:input type="date" wire:model="guaranteeUntil" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.nextTechnicalInspection') }}</flux:label>
                <flux:input type="date" wire:model="nextInspection" />
            </flux:field>

            <flux:field class="sm:col-span-2">
                <flux:label>{{ __('inventory.borrowable') }}</flux:label>
                <div class="flex">
                    <div class="flex-1 items-center border border-r-0 border-zinc-200 rounded-l-md px-3 py-2 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300 text-sm">{{ __('inventory.borrowableText') }}</div>
                    <div class="flex items-center border border-zinc-200 rounded-r-md px-3 py-1 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">
                        <flux:switch wire:model="borrowable" />
                    </div>
                </div>
            </flux:field>
        </div>
        <div class="flex w-full justify-end gap-x-4 mt-6">
            <flux:button variant="primary" icon="save" wire:click="confirmSave" class="cursor-pointer">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </div>

    <x-confirm-modal
        name="retire"
        :heading="__('inventory.retire')"
        :question="__('inventory.retireItemDialogQuestion', ['item' => $item->title])"
        :button="__('inventory.retire')"
        action="save"
    />
</div>
