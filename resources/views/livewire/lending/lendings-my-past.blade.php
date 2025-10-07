<div class="p-6 sm:px-8 overflow-y-auto flex flex-col h-full">
    <div class="sm:flex sm:items-center mb-8">
        <div class="space-y-4">
            <flux:heading size="xl">{{ __('lending.myLendingsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('lending.myLendingsText') }}</flux:text>
        </div>
    </div>
    <div class="grid md:grid-cols-[1fr_12.5rem] gap-6">
        <div>
            @if (count($lendingsPast) > 0)
            <div>
                <div class="text-lg font-bold dark:text-white">{{ __('lending.pastLendings') }}</div>
                <div class="mt-3 grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach ($lendingsPast as $item)
                        <div><x-lending-link-box :item="$item" /></div>
                    @endforeach
                </div>
                <div class="mt-6">
                    {{ $lendingsPast->links() }}
                </div>
            </div>
            @endif
        </div>

        <div>
            <x-legend-lending />
        </div>
    </div>
</div>
