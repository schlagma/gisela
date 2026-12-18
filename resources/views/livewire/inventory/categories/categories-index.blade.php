<div class="p-6 sm:px-8 overflow-y-auto space-y-8">
    <div class="sm:flex">
        <div class="sm:flex-auto">
            <flux:heading size="xl">{{ __('inventory.categoriesTitle') }}</flux:heading>
        </div>
        <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
            @can('categories.create')
            <flux:button variant="primary" icon="plus" wire:navigate href="{{ route('categories-add') }}">
                {{ __('inventory.addCategory') }}
            </flux:button>
            @endcan
        </div>
    </div>

    <flux:field>
        <flux:label>{{ __('inventory.searchCategories') }}</flux:label>
        <flux:input
            wire:model.live.debounce.250ms="search"
            placeholder="{{ __('inventory.searchCategoriesPlaceholder') }}"
            clearable
        />
    </flux:field>

    <div>
        @if (count($categories) > 0)
            <flux:table>
                <flux:table.columns>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'title'" :direction="$sortDirection" wire:click="sort('title')">{{ __('inventory.title') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$this->currentSort() === 'description'" :direction="$sortDirection" wire:click="sort('description')">{{ __('inventory.description') }}</flux:table.column>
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
                                @canany(['categories.update', 'categories.delete'])
                                    <flux:dropdown>
                                        <flux:button size="sm" icon="ellipsis-vertical" title="{{ __('common.options') }}" />
                                        <flux:menu>
                                            <flux:menu.item
                                                wire:navigate 
                                                href="{{ route('categories-edit', ['id' => $category->id]) }}"
                                                icon="pencil"
                                                title="{{ __('common.edit') }}"
                                            >
                                                {{ __('common.edit') }}
                                            </flux:menu.item>
                                            <flux:menu.item
                                                variant="danger"
                                                wire:click="checkUsage({{ $category->id }})"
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
                <flux:pagination :paginator="$categories" />
            </div>
        @else
            <flux:callout variant="warning" icon="exclamation-circle" heading="{{ __('inventory.noSearchResults') }}" />
        @endif
    </div>

    <x-category-check-usage-modal :items="$items" :categoryTitle="$categoryToDeleteTitle" />

    <flux:modal name="delete" class="md:w-96">
        <div class="space-y-6">
            <flux:heading size="lg" class="modal-header">{{ __('common.delete') }}</flux:heading>

            <div class="overflow-y-auto">
                <flux:text class="mb-6">{{ __('inventory.deleteCategoryDialogQuestion', ['category' => $categoryToDeleteTitle]) }}</flux:text>
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button variant="primary" icon="trash-2" wire:click="delete">{{ __('common.delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>