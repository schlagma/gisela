<div class="p-6 sm:px-8 overflow-y-auto flex flex-col h-full">
    <div class="grid gap-6">
        <div>
            <div class="sm:flex mb-6">
                <div class="space-y-4">
                    <flux:heading size="xl">{{ __('lending.myLendingsTitle') }}</flux:heading>
                    <flux:text class="text-base">{{ __('lending.myLendingsText') }}</flux:text>
                </div>
                <div class="ml-auto mt-4 sm:mt-0">
                    <flux:modal.trigger name="legend">
                        <flux:button icon="info">{{ __('common.legend') }}</flux:button>
                    </flux:modal.trigger>
                </div>
            </div>

            <flux:navbar class="border-b border-zinc-200 dark:border-zinc-700 mb-6 overflow-x-auto">
                <flux:navbar.item href="{{ route('lending-my') }}" icon="package-open">{{ __('lending.currentLendings') }}</flux:navbar.item>
                <flux:navbar.item href="{{ route('lending-my-past') }}" icon="package">{{ __('lending.pastLendings') }}</flux:navbar.item>
            </flux:navbar>

            <div>
                @if(count($lendingsPast) > 0)
                    <div>
                        <div class="mt-3 grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4 gap-6">
                            @foreach($lendingsPast as $item)
                                <div><x-lending-link-box :item="$item" /></div>
                            @endforeach
                        </div>
                        <div class="pagination mt-6">
                            <flux:pagination :paginator="$lendingsPast" />
                        </div>
                    </div>
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>
    </div>

    <flux:modal name="legend">
        <x-legend-lending />
    </flux:modal>
</div>
