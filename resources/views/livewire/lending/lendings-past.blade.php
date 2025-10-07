<div class="p-6 sm:px-8 flex flex-col h-full space-y-8">
    <div class="flex flex-col sm:flex-row gap-6">
        <div class="space-y-4 flex-1">
            <flux:heading size="xl">{{ __('lending.pastLendingsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('lending.pastLendingsText') }}</flux:text>
        </div>
        <div class="flex justify-end">
            <flux:button wire:navigate href="{{ route('lending-all') }}">{{ __('common.back') }}</flux:button>
        </div>
    </div>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4 pb-8">
        <div>
            <div class="text-lg font-semibold dark:text-white">{{ __('lending.returned') }}</div>
            <div class="mt-3 grid grid-cols-1 gap-5">
                @if (count($lendingsReturned) > 0)
                    @foreach ($lendingsReturned as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>

        <div>
            <div class="text-lg font-semibold dark:text-white">{{ __('lending.rejected') }}</div>
            <div class="mt-3 grid grid-cols-1 gap-5">
                @if (count($lendingsRejected) > 0)
                    @foreach ($lendingsRejected as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>

        <div>
            <div class="text-lg font-semibold dark:text-white">{{ __('lending.withdrawn') }}</div>
            <div class="mt-3 grid grid-cols-1 gap-5">
                @if (count($lendingsWithdrawn) > 0)
                    @foreach ($lendingsWithdrawn as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>
    </div>
</div>
