<div class="px-6 pt-6 sm:px-8 flex flex-col">
    <div class="space-y-12">
        <div class="pb-12">
            <div class="space-y-4">
                <flux:heading size="xl">{{ __('lending.lendingRequestTitle') }}</flux:heading>
                <flux:text class="text-base">{{ __('lending.lendingRequestIntro') }}</flux:text>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-2">
                <div class="space-y-8">
                    <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('lending.contactData') }}</flux:heading>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <flux:field>
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.name') }}</flux:label>
                            <flux:input icon="user" wire:model.live="name" placeholder="Max Mustermann" />
                            <flux:error name="name" />
                        </flux:field>

                        <flux:field>
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.emailAddress') }}</flux:label>
                            <flux:input icon="mail" wire:model.live="email" placeholder="mustermann@example.org" />
                            <flux:error name="email" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('lending.organization') }}</flux:label>
                            <flux:input icon="landmark" wire:model.live="organization" placeholder="{{ __('lending.organizationPlaceholder') }}" />
                        </flux:field>

                        <flux:field>
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.address') }}</flux:label>
                            <flux:input icon="map-pin-house" wire:model.live="address" placeholder="Max-Planck-Ring 7, 98693 Ilmenau" />
                            <flux:error name="address" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('lending.phoneNumber') }}</flux:label>
                            <flux:input icon="phone" wire:model.live="phoneNumber" placeholder="+49 1234 56789" />
                        </flux:field>
                    </div>

                    <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('lending.event') }}</flux:heading>
                    <flux:text class="text-base">{{ __('lending.projectDescriptionHint') }}</flux:text>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <flux:field class="col-span-full">
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.name') }}</flux:label>
                            <flux:input icon="party-popper" wire:model.live="projectName" />
                            <flux:error name="projectName" />
                        </flux:field>

                        <flux:field>
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.begin') }}</flux:label>
                            <flux:input icon="calendar-range" type="date" wire:model.live="projectBegin" />
                            <flux:error name="projectBegin" />
                        </flux:field>

                        <flux:field>
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.end') }}</flux:label>
                            <flux:input icon="calendar-range" type="date" wire:model.live="projectEnd" />
                            <flux:error name="projectEnd" />
                        </flux:field>

                        <flux:field class="col-span-full">
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.projectDescription') }}</flux:label>
                            <flux:description>(mind. 300 Zeichen)</flux:description>
                            <flux:editor
                                toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                                wire:model.live="projectDescription"
                                placeholder="{{ __('lending.describeYourProject') }}"
                            />
                            <flux:error name="projectDescription" />
                        </flux:field>
                    </div>

                    <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('lending.pickupAndReturn') }}</flux:heading>
                    <flux:text class="text-base">{{ __('lending.pickupAndReturnText') }}</flux:text>
                    <div class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-2">
                        <flux:field>
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.pickup') }}</flux:label>
                            <flux:input icon="calendar-arrow-up" type="datetime-local" wire:model.live="pickup" />
                            <flux:error name="pickup" />
                        </flux:field>
                        <flux:field>
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.return') }}</flux:label>
                            <flux:input icon="calendar-arrow-down" type="datetime-local" wire:model.live="return" />
                            <flux:error name="return" />
                        </flux:field>
                    </div>

                    <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('lending.miscellaneous') }}</flux:heading>
                    <div class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-2">
                        <flux:field class="col-span-full">
                            <flux:label>{{ __('lending.notes') }}</flux:label>
                            <flux:editor
                                toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                                wire:model.live="notes"
                                placeholder="{{ __('lending.notesPlaceholder') }}"
                            />
                        </flux:field>

                        <flux:field class="col-span-full">
                            <flux:label badge="{{ __('common.required') }}">{{ __('lending.lendingRegulations') }}</flux:label>
                            <div class="flex">
                                <div class="items-center border border-r-0 border-zinc-200 rounded-l-md px-3 py-2 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">
                                    <flux:checkbox wire:model.change="termsAccepted" />
                                </div>
                                <div class="flex-1 items-center border border-zinc-200 rounded-r-md px-3 py-2 text-zinc-800 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">
                                    <flux:label>{{ __('lending.lendingRegulationsText') }}</flux:label>
                                    <div class="flex flex-wrap gap-2">
                                        <flux:button size="sm" icon="external-link" href="{{ route('lending-regulations') }}" target="_blank">{{ __('lending.lendingRegulations') }}</flux:button>
                                        <flux:button size="sm" icon="external-link" href="{{ route('privacy') }}" target="_blank">{{ __('common.privacyPolicy') }}</flux:button>
                                    </div>
                                </div>
                            </div>
                            <flux:error name="termsAccepted" />
                        </flux:field>
                    </div>
                </div>
                <div>
                    <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('lending.items') }}</flux:heading>
                    <div class="space-y-6">
                        @foreach($items as $subitems)
                            <div class="overflow-hidden shadow-sm ring-1 ring-zinc-200 dark:ring-zinc-700 rounded-lg">
                                <flux:table>
                                    <flux:table.columns>
                                        <flux:table.column colspan="3" class="bg-zinc-100 dark:bg-zinc-800 border-zinc-200 dark:border-zinc-700 !pl-3 !py-2">{{ $subitems[0]->group_title }}</flux:table.column>
                                    </flux:table.columns>
                                    <flux:table.rows>
                                        @foreach ($subitems as $item)
                                        <flux:table.row>
                                            <flux:table.cell class="w-[4.75rem] !pl-3 !pr-0">
                                                @if($item->image)
                                                    <img src="/item-img/{{ $item->id }}/0-100.jpg" class="size-[3.5rem] border border-zinc-300 rounded-md">
                                                @else
                                                    <div class="size-[3.5rem] bg-zinc-200 dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 rounded-md flex">
                                                        <flux:icon.image class="text-zinc-400 dark:text-zinc-500 size-8 m-auto" />
                                                    </div>
                                                @endif
                                            </flux:table.cell>
                                            <flux:table.cell class="flex flex-col gap-2">
                                                <flux:link wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}">{{ $item->title }}</flux:link>
                                                <span class="text-sm">{{ $item->id }}&nbsp; &middot;&nbsp; <flux:link wire:navigate href="{{ route('places-view', ['id' => $item->place]) }}">{{ $item->place_title }}</flux:link></span>
                                            </flux:table.cell>
                                            <flux:table.cell class="whitespace-nowrap text-right w-[7.2rem] pr-3!">
                                                <div class="flex gap-2">
                                                    @if($item->number > 1)
                                                        <flux:input type="number" class="!w-[6rem]" wire:change="$js.changeItemNumber({{ $item->id }}, event.currentTarget.value)" value="{{ $item->cart_number }}" min="1" max="{{ $item->number }}" />
                                                    @else
                                                        <flux:input type="number" class="!w-[6rem]" value="{{ $item->cart_number }}" min="1" max="{{ $item->number }}" disabled />
                                                    @endif
                                                    <flux:button icon="trash-2" wire:click="removeFromCart({{ $item->id }})" title="{{ __('common.remove') }}" />
                                                </div>
                                            </flux:table.cell>
                                        </flux:table.row>
                                        @endforeach
                                    </flux:table.rows>
                                </flux:table>
                        </div>
                        @endforeach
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
                            wire:click="addToCart"
                        >
                            {{ __('common.add') }}
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="py-6 -mx-8 mt-auto px-8 flex items-center justify-end gap-x-4 border-t border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800">
        <flux:button icon="ban" wire:navigate href="{{ route('items-index') }}">
            {{ __('common.cancel') }}
        </flux:button>
        <flux:button variant="primary" icon="save" wire:click="sendRequest">
            {{ __('lending.sendRequest') }}
        </flux:button>
    </div>
</div>

@script
<script>
$js('changeItemNumber', ($id, $number) => {
    $wire.changeItemNumber($id, $number);
})
</script>
@endscript