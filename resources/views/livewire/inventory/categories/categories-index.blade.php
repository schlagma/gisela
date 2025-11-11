<div class="p-6 sm:px-8 overflow-y-auto">
    <div class="sm:flex">
        <div class="sm:flex-auto">
            <flux:heading size="xl">{{ __('inventory.categoriesTitle') }}</flux:heading>
        </div>
        <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
            @canany(['admin', 'hv'], Auth::user())
            <flux:button variant="primary" icon="plus" wire:navigate href="{{ route('categories-add') }}">
                {{ __('inventory.addCategory') }}
            </flux:button>
            @endcanany
        </div>
    </div>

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
        @if (count($categories) > 0)
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('inventory.title') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.description') }}</flux:table.column>
                    <flux:table.column>
                        <span class="sr-only">{{ __('common.options') }}</span>
                    </flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach($categories as $category)
                        <flux:table.row>
                            <flux:table.cell>{{ $category->title }}</flux:table.cell>
                            <flux:table.cell>{{ $category->description }}</flux:table.cell>
                            <flux:table.cell class="flex justify-end gap-2">
                                @can('editor', Auth::user())
                                    <flux:dropdown>
                                        <flux:button size="sm" icon="ellipsis-vertical" title="{{ __('common.options')" />
                                        <flux:menu>
                                            <flux:menu.item
                                                wire:navigate 
                                                href="{{ route('categories-edit', ['id' => $category->id]) }}"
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
        <flux:pagination :paginator="$categories" />
    </div>
</div>