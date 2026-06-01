<div class="p-6 sm:px-8 flex flex-col h-full space-y-8">
    <div class="flex flex-col sm:flex-row gap-6">
        <div class="space-y-4 flex-1">
            <flux:heading size="xl">{{ __('lending.lendingRequestsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('lending.lendingRequestsText') }}</flux:text>
        </div>
    </div>

    <flux:navbar class="border-b border-zinc-200 dark:border-zinc-700 mb-6 -mt-2 overflow-x-auto">
        <flux:navbar.item wire:navigate href="{{ route('lending-all') }}" icon="package-open" current>{{ __('lending.currentLendings') }}</flux:navbar.item>
        <flux:navbar.item wire:navigate href="{{ route('lending-past') }}" icon="package">{{ __('lending.pastLendings') }}</flux:navbar.item>
    </flux:navbar>

    <flux:kanban class="pb-4 grid grid-cols-4">
        <flux:kanban.column class="w-auto">
            <flux:kanban.column.header heading="{{ __('lending.submitted') }}" :count="count($lendingsSubmitted)" />
            <flux:kanban.column.cards>
                @if(count($lendingsSubmitted) > 0)
                    @foreach($lendingsSubmitted as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </flux:kanban.column.cards>
        </flux:kanban.column>

        <flux:kanban.column class="w-auto">
            <flux:kanban.column.header heading="{{ __('lending.inProcess') }}" :count="count($lendingsInProcess)" />
            <flux:kanban.column.cards>
                @if(count($lendingsInProcess) > 0)
                    @foreach($lendingsInProcess as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </flux:kanban.column.cards>
        </flux:kanban.column>

        <flux:kanban.column class="w-auto">
            <flux:kanban.column.header heading="{{ __('lending.ready') }}" :count="count($lendingsReady)" />
            <flux:kanban.column.cards>
                @if(count($lendingsReady) > 0)
                    @foreach($lendingsReady as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </flux:kanban.column.cards>
        </flux:kanban.column>

        <flux:kanban.column class="w-auto">
            <flux:kanban.column.header heading="{{ __('lending.borrowed') }}" :count="count($lendingsBorrowed)" />
            <flux:kanban.column.cards>
                @if(count($lendingsBorrowed) > 0)
                    @foreach($lendingsBorrowed as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </flux:kanban.column.cards>
        </flux:kanban.column>
    </flux:kanban>
</div>
