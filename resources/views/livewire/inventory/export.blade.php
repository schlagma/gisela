<div class="px-6 pt-6 sm:px-8 flex flex-col gap-8">
    <div class="space-y-8">
        <div class="space-y-4">
            <flux:heading size="xl">{{ __('inventory.exportDataTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('inventory.exportDataIntro') }}</flux:text>
        </div>

        <div class="flow-root grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-6">
            @php
                $relationOptions = [ '=', '<=', '<', '>=', '>', '!=' ];
            @endphp
            <flux:field class="grid grid-cols-[auto_1fr_auto] rounded-md shadow-xs">
                <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                    <flux:checkbox id="filterCheckboxDateOfReceipt" type="checkbox" wire:model="dateOfReceiptActive" />
                    <label for="filterCheckboxDateOfReceipt" class="sr-only text-black dark:text-white">{{ __('inventory.dateOfReceipt') }}</label>
                </div>
                <flux:label for="inputDateOfReceipt" class="mb-0! inline-flex items-center border border-r-0 border-zinc-200 px-3 py-2.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.dateOfReceipt') }}</flux:label>
                <div class="inset-y-0 flex items-center">
                    <flux:select
                        wire:model="dateOfReceiptRelation"
                        class="h-[2.6rem] w-18! rounded-none rounded-tr-md border-b-0"
                    >
                        @foreach($relationOptions as $item)
                            <flux:select.option>{{ $item }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="col-span-2">
                    <flux:input type="date" wire:model="dateOfReceipt" class="flux-input-rounded-br-md" />
                </div>
            </flux:field>

            <flux:field class="grid grid-cols-[auto_1fr] rounded-md shadow-xs">
                <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                    <flux:checkbox id="filterCheckboxNotRetired" type="checkbox" wire:model="notRetiredActive" />
                    <label for="filterCheckboxNotRetired" class="sr-only text-black dark:text-white">{{ __('inventory.notRetired') }}</label>
                </div>
                <flux:label for="selectNotRetired" class="mb-0! inline-flex items-center border border-zinc-200 rounded-tr-md px-3 py-2.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.dateOfRetirement') }}</flux:label>
                <flux:select variant="listbox" id="selectNotRetired" wire:model="notRetired" class="flux-input-rounded-br-md">
                    <flux:select.option value="true">{{ __('inventory.notRetired') }}</flux:select.option>
                    <flux:select.option value="false">{{ __('inventory.retired') }}</flux:select.option>
                </flux:select>
            </flux:field>

            <flux:field class="grid grid-cols-[auto_1fr_auto] rounded-md shadow-xs">
                <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                    <flux:checkbox id="filterCheckboxDateOfRetirement" type="checkbox" wire:model="dateOfRetirementActive" />
                    <label for="filterCheckboxDateOfRetirement" class="sr-only text-black dark:text-white">{{ __('inventory.dateOfRetirement') }}</label>
                </div>
                <flux:label class="mb-0! inline-flex items-center border border-r-0 border-zinc-200 px-3 py-2.5.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.dateOfRetirement') }}</flux:label>
                <div class="inset-y-0 flex items-center">
                    <flux:select
                        wire:model="dateOfRetirementRelation"
                        class="h-[2.6rem] w-18! rounded-none rounded-tr-md border-b-0"
                    >
                        @foreach($relationOptions as $item)
                            <flux:select.option>{{ $item }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="col-span-2">
                    <flux:input type="date" wire:model="dateOfRetirement" class="flux-input-rounded-br-md" />
                </div>
            </flux:field>

            <flux:field class="grid grid-cols-[auto_1fr_auto] rounded-md shadow-xs">
                <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                    <flux:checkbox id="filterCheckboxAcquisitionCost" type="checkbox" wire:model="acquisitionCostActive" />
                    <label for="filterCheckboxAcquisitionCost" class="sr-only text-black dark:text-white">{{ __('inventory.acquisitionCost') }}</label>
                </div>
                <flux:label for="inputAcquisitionCost" class="mb-0! inline-flex items-center border border-r-0 border-zinc-200 px-3 py-2.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.acquisitionCost') }}</flux:label>
                <div class="inset-y-0 flex items-center">
                    <flux:select
                        wire:model="acquisitionCostRelation"
                        class="h-[2.6rem] w-18! rounded-none rounded-tr-md border-b-0"
                    >
                        @foreach($relationOptions as $item)
                            <flux:select.option>{{ $item }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="col-span-2">
                    <flux:input
                        type="number"
                        wire:model="acquisitionCost"
                        min="0"
                        step=".01"
                        class="flux-input-rounded-br-md"
                    />
                </div>
            </flux:field>

            <flux:field>
                <div class="grid grid-cols-[auto_1fr] rounded-md shadow-xs">
                    <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                        <flux:checkbox id="filterCheckboxBorrowable" type="checkbox" wire:model="borrowableActive" />
                        <label for="filterCheckboxBorrowable" class="sr-only text-black dark:text-white">{{ __('inventory.borrowable') }}</label>
                    </div>
                    <flux:label for="selectBorrowable" class="mb-0! inline-flex items-center border border-zinc-200 rounded-tr-md px-3 py-2.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.borrowable') }}</flux:label>
                    <flux:select variant="listbox" id="selectBorrowable" wire:model="borrowable" class="flux-input-rounded-br-md">
                        <flux:select.option value="yes" selected>{{ __('common.yes') }}</flux:select.option>
                        <flux:select.option value="no">{{ __('common.no') }}</flux:select.option>
                    </flux:select>
                </div>
            </flux:field>

            <flux:field>
                <div class="grid grid-cols-[auto_1fr] rounded-md shadow-xs">
                    <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                        <flux:checkbox id="filterCheckboxCategory" type="checkbox" wire:model="categoryActive" />
                        <label for="filterCheckboxCategory" class="sr-only text-black dark:text-white">{{ __('inventory.category') }}</label>
                    </div>
                    <flux:label for="selectCategory" class="mb-0! inline-flex items-center border border-zinc-200 rounded-tr-md px-3 py-2.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.category') }}</flux:label>
                    <flux:pillbox
                        variant="listbox"
                        multiple
                        searchable
                        id="selectCategory"
                        wire:model="category"
                        class="flux-input-rounded-br-md"
                        placeholder="{{ __('inventory.selectCategory') }}"
                    >
                        @foreach ($categories as $category)
                        <flux:pillbox.option value="{{ $category->id }}">{{ $category->title }}</flux:pillbox.option>
                        @endforeach
                    </flux:pillbox>
                </div>
            </flux:field>

            <flux:field>
                <div class="grid grid-cols-[auto_1fr] rounded-md shadow-xs">
                    <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                        <flux:checkbox id="filterCheckboxGroup" type="checkbox" wire:model="groupActive" />
                        <label for="filterCheckboxGroup" class="sr-only text-black dark:text-white">{{ __('inventory.group') }}</label>
                    </div>
                    <flux:label for="selectGroup" class="mb-0! inline-flex items-center border border-zinc-200 rounded-tr-md px-3 py-2.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.group') }}</flux:label>
                    <flux:pillbox
                        variant="listbox"
                        multiple
                        searchable
                        wire:model="group"
                        class="flux-input-rounded-br-md"
                        placeholder="{{ __('inventory.selectGroup') }}"
                    >
                        @foreach($groups as $group)
                            <flux:pillbox.option value="{{ $group->id }}">{{ $group->title }}</flux:pillbox.option>
                        @endforeach
                    </flux:pillbox>
                </div>
            </flux:field>

            <flux:field>
                <div class="grid grid-cols-[auto_1fr] rounded-md shadow-xs">
                    <div class="flex row-span-2 h-full border border-r-0 border-zinc-200 px-3 pt-3 rounded-l-md bg-zinc-100 dark:bg-white/5 dark:border-white/10">
                        <flux:checkbox id="filterCheckboxPlace" type="checkbox" wire:model="placeActive" />
                        <label for="filterCheckboxPlace" class="sr-only text-black dark:text-white">{{ __('common.filterBy') }} {{ __('inventory.place') }}</label>
                    </div>
                    <flux:label for="selectPlace" class="mb-0! inline-flex items-center border border-zinc-200 rounded-tr-md px-3 py-2.5 text-zinc-700 bg-zinc-100 dark:bg-white/5 dark:border-white/10 border-b-0 dark:text-gray-300 font-bold">{{ __('inventory.place') }}</flux:label>
                    <flux:pillbox
                        variant="listbox"
                        multiple
                        searchable
                        id="selectPlace"
                        wire:model="place"
                        class="flux-input-rounded-br-md"
                        placeholder="{{ __('inventory.selectPlace') }}"
                    >
                        @foreach ($places as $place)
                        <flux:pillbox.option value="{{ $place->id }}">{{ $place->title }}</flux:pillbox.option>
                        @endforeach
                    </flux:pillbox>
                </div>
            </flux:field>
        </div>

        <flux:fieldset>
            <flux:legend>{{ __('inventory.columns') }}</flux:legend>
            <div class="px-4 py-2.5 grid gap-3">
                <div class="grid sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-x-6 gap-y-4">
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.inventoryNumberLong') }}" wire:model="columnInventoryNumberActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.title') }}" wire:model="columnTitleActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.description') }}" wire:model="columnDescriptionActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.condition') }}" wire:model="columnConditionActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.number') }}" wire:model="columnNumberActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.partOf') }}" wire:model="columnPartOfActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.group') }}" wire:model="columnGroupActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.category') }}" wire:model="columnCategoryActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.place') }}" wire:model="columnPlaceActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.dateOfReceipt') }}" wire:model="columnDateOfReceiptActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.dateOfRetirement') }}" wire:model="columnDateOfRetirementActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.acquisitionCost') }}" wire:model="columnAcquisitionCostActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.project') }}" wire:model="columnProjectActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.receipt') }}" wire:model="columnReceiptActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.supplier') }}" wire:model="columnSupplierActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.dateOfAccounting') }}" wire:model="columnDateOfAccountingActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.guaranteeUntil') }}" wire:model="columnGuaranteeUntilActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.nextTechnicalInspection') }}" wire:model="columnNextTechnicalInspectionActive" />
                    </div>
                    <div class="flex items-center">
                        <flux:checkbox label="{{ __('inventory.borrowable') }}" wire:model="columnBorrowableActive" />
                    </div>
                </div>
            </div>
        </flux:fieldset>
    </div>


    <div class="mt-auto py-6 -mx-8 px-8 flex flex-col sm:flex-row gap-3 items-center justify-end border-t border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800">
        <flux:button variant="primary" icon="file-text" wire:click="export('pdf')">
            {{ __('inventory.exportAsPDF') }}
        </flux:button>
        <flux:button variant="primary" icon="file-spreadsheet" wire:click="export('csv')">
            {{ __('inventory.exportAsCSV') }}
        </flux:button>
    </div>
</div>