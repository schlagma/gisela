<div class="p-6 sm:px-8 overflow-y-auto">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <flux:heading size="xl">{{ __('inventory.placesTitle') }}</flux:heading>
        </div>
        <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
            @canany(['admin', 'hv'], Auth::user())
            <flux:button variant="primary" icon="plus" wire:navigate href="{{ route('places-add') }}">
                {{ __('inventory.addPlace') }}
            </flux:button>
            @endcanany
        </div>
    </div>

    @if ($ready)
    <div class="mt-6 flow-root">
        <div class="mb-8 grid sm:grid-cols-2 gap-6">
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
                                @can('editor', Auth::user())
                                    <flux:dropdown>
                                        <flux:button size="sm" icon="ellipsis-vertical" title="{{ __('common.options')" />
                                        <flux:menu>
                                            <flux:menu.item
                                                wire:navigate 
                                                href="{{ route('places-edit', ['id' => $place->id]) }}"
                                                icon="pencil"
                                                title="{{ __('common.edit') }}"
                                            >
                                                {{ __('common.edit') }}
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @endcan
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @else
            <flux:callout variant="warning" icon="exclamation-circle" heading="{{ __('inventory.noSearchResults') }}" />
        @endif
    </div>

    <div class="pagination">
        <flux:pagination :paginator="$places" />
    </div>

    @else
    <div class="flex h-full mt-[5rem]">
        <div class="flex flex-col m-auto">
            <div class="mx-auto mb-6 text-zinc-500">@svg('mdi-alert-box', 'size-14')</div>
            <p class="text-2xl text-center">Keine Orte vorhanden.<br>Über den Button oben kannst du welche anlegen.</p>
        </div>
    </div>
    @endif
</div>
