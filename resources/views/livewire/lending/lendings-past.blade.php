<div class="p-6 sm:px-8 flex flex-col h-full space-y-8">
    <div class="flex flex-col sm:flex-row gap-6">
        <div class="space-y-4 flex-1">
            <flux:heading size="xl">{{ __('lending.lendingRequestsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('lending.lendingRequestsText') }}</flux:text>
        </div>
    </div>

    <flux:navbar class="border-b border-zinc-200 mb-6 -mt-2">
        <flux:navbar.item href="{{ route('lending-all') }}" icon="package-open">{{ __('lending.currentLendings') }}</flux:navbar.item>
        <flux:navbar.item href="{{ route('lending-past') }}" icon="package">{{ __('lending.pastLendings') }}</flux:navbar.item>
    </flux:navbar>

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
