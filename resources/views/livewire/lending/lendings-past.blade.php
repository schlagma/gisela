<div class="p-6 sm:px-8 flex flex-col h-full space-y-8">
    <div class="flex flex-col sm:flex-row gap-6">
        <div class="space-y-4 flex-1">
            <flux:heading size="xl">{{ __('lending.lendingRequestsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('lending.lendingRequestsText') }}</flux:text>
        </div>
    </div>

    <flux:navbar class="border-b border-zinc-200 dark:border-zinc-700 mb-6 -mt-2">
        <flux:navbar.item wire:navigate href="{{ route('lending-all') }}" icon="package-open">{{ __('lending.currentLendings') }}</flux:navbar.item>
        <flux:navbar.item wire:navigate href="{{ route('lending-past') }}" icon="package">{{ __('lending.pastLendings') }}</flux:navbar.item>
    </flux:navbar>

    <div>
        <div class="border border-zinc-200 dark:border-zinc-700 rounded-lg overflow-hidden" x-data="{ expanded: false }">
            <button class="bg-zinc-100 dark:bg-zinc-800 px-4 py-3 font-semibold flex w-full cursor-pointer" @click="expanded = !expanded">
                <flux:icon name="funnel" class="mr-3 text-zinc-500 dark:text-white/80" />
                <span>{{ __('inventory.filterResults') }}</span>
                <flux:icon name="chevron-down" class="ml-auto text-zinc-500 dark:text-white/80" x-show="!expanded" />
                <flux:icon name="chevron-up" class="ml-auto text-zinc-500 dark:text-white/80" x-show="expanded" />
            </button>
        
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 px-4 pt-3 pb-4 border-t border-zinc-200 dark:border-zinc-700" x-show="expanded" x-collapse>
                <div>
                    <flux:input icon="search" label="{{ __('inventory.title') }}" wire:model.live="title" clearable />
                </div>
                <div>
                    <flux:input icon="search" label="{{ __('lending.name') }}" wire:model.live="name" clearable />
                </div>
                <div>
                    <flux:input icon="search" label="{{ __('lending.organization') }}" wire:model.live="organization" clearable />
                </div>
                <flux:field class="sm:col-span-2 lg:col-span-3 xl:col-span-2">
                    <flux:label>{{ __('inventory.groups') }}</flux:label>
                    <flux:pillbox
                        searchable
                        multiple
                        wire:model.live="group"
                        placeholder="{{ __('inventory.filterByGroup') }}"
                    >
                        @foreach($groups as $item)
                            <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }}</flux:pillbox.option>
                        @endforeach
                    </flux:pillbox>
                </flux:field>
                <flux:field class="sm:col-span-2 lg:col-span-3 xl:col-span-2">
                    <flux:label>{{ __('lending.status') }}</flux:label>
                    <flux:pillbox
                        searchable
                        multiple
                        wire:model.live="status"
                        placeholder="{{ __('lending.filterByStatus') }}"
                    >
                        <flux:pillbox.option value="5">{{ __('lending.returned') }}</flux:pillbox.option>
                        <flux:pillbox.option value="6">{{ __('lending.rejected') }}</flux:pillbox.option>
                        <flux:pillbox.option value="7">{{ __('lending.withdrawn') }}</flux:pillbox.option>
                    </flux:pillbox>
                </flux:field>
            </div>
        </div>

        @if(count($lendings) > 0)
            <div class="mt-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4 gap-6">
                    @foreach($lendings as $item)
                        <div><x-lending-link-box :item="$item" /></div>
                    @endforeach
                </div>
                <div class="pagination mt-6">
                    <flux:pagination :paginator="$lendings" />
                </div>
            </div>
        @else
            <div class="mt-6">
                <x-lending-no-entries-found />
            </div>
        @endif
    </div>
</div>
