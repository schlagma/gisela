<flux:modal name="usage" class="md:w-96">
    <div class="space-y-6">
        <flux:heading size="lg" class="modal-header">{{ __('common.delete') }}</flux:heading>

        <div class="overflow-y-auto">
            <flux:text class="mb-6">{{ __('inventory.groupStillInUse', ['group' => $groupTitle]) }}</flux:text>

            <div class="flex flex-wrap gap-2">
                @foreach($items as $item)
                    <flux:button
                        wire:navigate 
                        href="{{ route('items-view', ['id' => $item->id]) }}"
                        size="sm"
                    >
                        {{ $item->title }} ({{ $item->id }})
                    </flux:button>
                @endforeach
                @foreach($lendings as $lending)
                    <flux:button
                        wire:navigate
                        href="{{ route('lending-view', ['id' => $lending->id]) }}"
                        size="sm"
                    >
                        {{ __('lending.lending') }}: {{ $lending->project_name }} ({{ $lending->id }})
                    </flux:button>
                @endforeach
            </div>
        </div>
    </div>
</flux:modal>