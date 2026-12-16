<div class="p-6 sm:px-8 overflow-y-auto space-y-8">
    <div class="flex flex-col md:flex-row">
        <div>
            <flux:heading size="xl">{{ __('inventory.placesTitle') }}</flux:heading>
        </div>
        <div class="flex flex-col xl:flex-row mt-4 md:mt-0 md:ml-auto gap-2">
            @can('places.create')
            <flux:button variant="primary" icon="plus" wire:navigate href="{{ route('places-add') }}">
                {{ __('inventory.addPlace') }}
            </flux:button>
            @endcan
        </div>
    </div>

    <div class="border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden" x-data="{ expanded: false }">
        <button class="bg-zinc-100 dark:bg-zinc-800 px-4 py-3 font-semibold flex w-full cursor-pointer" @click="expanded = !expanded">
            <flux:icon name="funnel" class="mr-3 text-zinc-500 dark:text-white/80" />
            <span>{{ __('inventory.filterResults') }}</span>
            <flux:icon name="chevron-down" class="ml-auto text-zinc-500 dark:text-white/80" x-show="!expanded" />
            <flux:icon name="chevron-up" class="ml-auto text-zinc-500 dark:text-white/80" x-show="expanded" />
        </button>
        
        <div class="grid sm:grid-cols-2 gap-6 px-4 pt-3 pb-4 border-t border-zinc-200 dark:border-zinc-700" x-show="expanded" x-collapse>
            <div>
                <flux:input icon="search" label="{{ __('inventory.title') }}" wire:model.live="title" clearable />
            </div>
            <div>
                <flux:input icon="search" label="{{ __('inventory.description') }}" wire:model.live="description" clearable />
            </div>
        </div>
    </div>

    <div>
        @if (count($places) > 0)
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('inventory.title') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.description') }}</flux:table.column>
                    <flux:table.column>
                        <span class="sr-only">{{ __('common.options') }}</span>
                    </flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach($places as $place)
                        <flux:table.row>
                            <flux:table.cell>
                                <flux:link wire:navigate href="{{ route('places-view', ['id' => $place->id]) }}">{{ $place->title }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell>{{ $place->description }}</flux:table.cell>
                            <flux:table.cell class="flex justify-end gap-2">
                                <flux:button
                                    variant="primary"
                                    size="sm"
                                    wire:navigate 
                                    href="{{ route('places-view', ['id' => $place->id]) }}"
                                    icon="eye"
                                    title="{{ __('common.view') }}"
                                >
                                    {{ __('common.view') }}
                                </flux:button>
                                @canany(['places.update', 'places.delete'])
                                    <flux:dropdown>
                                        <flux:button size="sm" icon="ellipsis-vertical" title="{{ __('common.options') }}" />
                                        <flux:menu>
                                            <flux:menu.item
                                                wire:navigate 
                                                href="{{ route('places-edit', ['id' => $place->id]) }}"
                                                icon="pencil"
                                                title="{{ __('common.edit') }}"
                                            >
                                                {{ __('common.edit') }}
                                            </flux:menu.item>
                                            <flux:menu.item
                                                variant="danger"
                                                wire:click="checkUsage({{ $place->id }})"
                                                icon="trash-2"
                                                title="{{ __('common.delete') }}"
                                            >
                                                {{ __('common.delete') }}
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @endcanany
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            <div class="pagination">
                <flux:pagination :paginator="$places" />
            </div>
        @else
            <flux:callout variant="warning" icon="exclamation-circle" heading="{{ __('inventory.noSearchResults') }}" />
        @endif
    </div>

    <x-place-check-usage-modal :items="$items" :placeTitle="$placeToDeleteTitle" />

    <flux:modal name="delete" class="md:w-96">
        <div class="space-y-6">
            <flux:heading size="lg" class="modal-header">{{ __('common.delete') }}</flux:heading>

            <div class="overflow-y-auto">
                <flux:text class="mb-6">{{ __('inventory.deletePlaceDialogQuestion', ['place' => $placeToDeleteTitle]) }}</flux:text>
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button variant="primary" icon="trash-2" wire:click="delete">{{ __('common.delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
