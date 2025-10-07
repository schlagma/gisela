<div class="p-6 sm:px-8 overflow-y-auto flex flex-col h-full">
    <div class="sm:flex sm:items-center mb-8">
        <div class="space-y-4">
            <flux:heading size="xl">{{ __('lending.myLendingsTitle') }}</flux:heading>
            <flux:text class="text-base">{{ __('lending.myLendingsText') }}</flux:text>
        </div>
    </div>
    <div class="grid md:grid-cols-[1fr_12.5rem] gap-6">
        <div>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6 pb-8">
                @if (count($lendingsCurrent) > 0)
                    @foreach ($lendingsCurrent as $item)
                        <div><x-lending-link-box :item="$item" /></div>
                    @endforeach
                @else
                    <div class="text-gray-700 dark:text-gray-300">Keine Ausleihen vorhanden.</div>
                @endif
            </div>
            @if (count($lendingsPast) > 0)
                <flux:button wire:navigate href="{{ route('lending-my-past') }}">{{ __('lending.pastLendingsTitle') }}</flux:button>
            @endif
        </div>

        <div>
            <x-legend-lending />
        </div>
    </div>
</div>
