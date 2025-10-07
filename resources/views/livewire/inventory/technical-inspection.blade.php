<div class="p-6 sm:px-8 overflow-y-auto flex flex-col h-full" x-data="{ action: '' }">
    <div class="space-y-8">
        <div class="space-y-4">
            <flux:heading size="xl">{{ __('inventory.technicalInspection') }}</flux:heading>
            <flux:text class="text-base">{{ __('inventory.technicalInspectionIntro') }}</flux:text>
        </div>

                @if (count($items) > 0)
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column class="min-w-[6.5rem]">{{ __('inventory.inventoryNumberShort') }}</flux:table.column>
                            <flux:table.column class="min-w-[12rem]">{{ __('inventory.title') }}</flux:table.column>
                            <flux:table.column class="min-w-[10rem]">{{ __('inventory.place') }}</flux:table.column>
                            <flux:table.column class="min-w-[10rem]">{{ __('inventory.group') }}</flux:table.column>
                            <flux:table.column class="min-w-[12.5rem]">{{ __('inventory.technicalInspection') }}</flux:table.column>
                            <flux:table.column><span class="sr-only">{{ __('inventory.options') }}</span></flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($items as $item)
                                <flux:table.row>
                                    <flux:table.cell>{{ $item->id }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->title }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->place }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->group }}</flux:table.cell>
                                    <flux:table.cell>{{ \Carbon\Carbon::parse($item->next_technical_inspection)->format('Y-m-d') }}</flux:table.cell>
                                    <flux:table.cell class="flex justify-end gap-2">
                                        <flux:button
                                            size="sm"
                                            variant="primary"
                                            icon="eye"
                                            wire:navigate
                                            href="{{ route('items-view', ['id' => $item->id]) }}"
                                        >
                                            {{ __('common.view') }}
                                        </flux:button>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @else
                <div>
                    <p class="text-zinc-800 dark:text-white">Die Suche ergab keine Ergebnisse.</p>
                </div>
                @endif

        <div class="mt-6">
            @if(count($items) > 0){{ $items->links() }}@endif
        </div>
    </div>
</div>