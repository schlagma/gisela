<div class="p-6 sm:px-8 overflow-y-auto flex flex-col h-full">
    <div class="grid md:grid-cols-[1fr_12.5rem] gap-6">
        <div>
            <div class="sm:flex sm:items-center mb-8">
                <div class="space-y-4">
                    <flux:heading size="xl">{{ __('lending.myLendingsTitle') }}</flux:heading>
                    <flux:text class="text-base">{{ __('lending.myLendingsText') }}</flux:text>
                </div>
            </div>
            <div>
                @if (count($lendingsCurrent) > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6 pb-8">
                        @foreach ($lendingsCurrent as $item)
                            <div><x-lending-link-box :item="$item" /></div>
                        @endforeach
                    </div>
                @else
                    <flux:callout variant="secondary" icon="info" heading="{{ __('common.noEntriesFound') }}" class="mb-6" />
                @endif
                @if ($lendingsPast > 0)
                    <flux:button wire:navigate href="{{ route('lending-my-past') }}">{{ __('lending.pastLendingsTitle') }}</flux:button>
                @endif
            </div>
        </div>

        <div>
            <x-legend-lending />
        </div>
    </div>
</div>
