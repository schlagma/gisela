<div class="p-6 sm:px-8 flex flex-col h-full space-y-8">
    <div class="flex flex-col sm:flex-row gap-6">
        <div class="space-y-4 flex-1">
            <flux:heading size="xl">{{ __('lending.lendingRequestsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('lending.lendingRequestsText') }}</flux:text>
        </div>
        <div class="flex justify-end">
            <flux:button wire:navigate href="{{ route('lending-past') }}" class="btn-neutral">{{ __('lending.pastLendings') }}</flux:button>
        </div>
    </div>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4 pb-8">
        <div>
            <div class="text-lg font-semibold dark:text-white">{{ __('lending.submitted') }}</div>
            <div class="mt-3 grid grid-cols-1 gap-5">
                @if (count($lendingsSubmitted) > 0)
                    @foreach ($lendingsSubmitted as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>

        <div>
            <div class="text-lg font-semibold dark:text-white">{{ __('lending.inProcess') }}</div>
            <div class="mt-3 grid grid-cols-1 gap-5">
                @if (count($lendingsInProcess) > 0)
                    @foreach ($lendingsInProcess as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>

        <div>
            <div class="text-lg font-semibold dark:text-white">{{ __('lending.ready') }}</div>
            <div class="mt-3 grid grid-cols-1 gap-5">
                @if (count($lendingsReady) > 0)
                    @foreach ($lendingsReady as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>

        <div>
            <div class="text-lg font-semibold dark:text-white">{{ __('lending.borrowed') }}</div>
            <div class="mt-3 grid grid-cols-1 gap-5">
                @if (count($lendingsBorrowed) > 0)
                    @foreach ($lendingsBorrowed as $item)
                        <x-lending-link-box :item="$item" />
                    @endforeach
                @else
                    <x-lending-no-entries-found />
                @endif
            </div>
        </div>
    </div>
</div>
