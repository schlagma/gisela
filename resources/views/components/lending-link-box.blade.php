<flux:kanban.card
    as="button"
    :heading="$item->project_name"
    wire:navigate href="{{ route('lending-view', ['id' => $item->id]) }}"
    class="cursor-pointer"
>
    <x-slot name="header">
        <div class="flex gap-2 items-center">
            @if($item->status == 1)
                <span class="inline-block size-3 shrink-0 rounded-full bg-zinc-700 dark:bg-zinc-400" aria-hidden="true"></span>
            @elseif($item->status == 2)
                <span class="inline-block size-3 shrink-0 rounded-full bg-amber-600" aria-hidden="true"></span>
            @elseif($item->status == 3)
                <span class="inline-block size-3 shrink-0 rounded-full bg-green-600" aria-hidden="true"></span>
            @elseif($item->status == 4)
                <span class="inline-block size-3 shrink-0 rounded-full bg-sky-600" aria-hidden="true"></span>
            @elseif($item->status == 5)
                <span class="inline-block size-3 shrink-0 rounded-full bg-purple-700" aria-hidden="true"></span>
            @elseif($item->status == 6)
                <span class="inline-block size-3 shrink-0 rounded-full bg-pink-700" aria-hidden="true"></span>
            @elseif($item->status == 7)
                <span class="inline-block size-3 shrink-0 rounded-full bg-red-700" aria-hidden="true"></span>
            @endif
            <flux:badge color="sky" size="sm">{{ $item->group_name }}</flux:badge>
            <flux:badge color="zinc" size="sm">
                @if($item->organization)
                    {{ $item->organization }}
                @else
                    {{ $item->name }}
                @endif
            </flux:badge>
        </div>
    </x-slot>
    @if($item->status == 2 || $item->status == 3 && $item->deposit > 0)
    <x-slot name="footer">
        <div class="flex flex-wrap gap-2">
            @if($item->status == 2)
                <div class="flex gap-1">
                    @if($item->ab_ok_date)
                        <span class="flex items-center">
                            <flux:icon.circle-check-big class="size-4 text-green-600" />
                        </span>
                    @else
                        <span class="flex items-center">
                            <flux:icon.circle class="size-4 text-zinc-500" />
                        </span>
                    @endif
                    <span class="block text-sm font-normal">AB-OK</span>
                </div>

                <div class="flex gap-1">
                    @if($item->hv_ok_date)
                        <span class="flex items-center">
                            <flux:icon.circle-check-big class="size-4 text-green-600" />
                        </span>
                    @else
                        <span class="flex items-center">
                            <flux:icon.circle class="size-4 text-zinc-500" />
                        </span>
                    @endif
                    <span class="block text-sm font-normal">HV-OK</span>
                </div>
            @endif

            @if($item->status == 2 && $item->deposit > 0 || $item->status == 3 && $item->deposit > 0)
                <div class="flex gap-1">
                    @if($item->deposit_paid_date)
                        <span class="flex items-center">
                            <flux:icon.circle-check-big class="size-4 text-green-600" />
                        </span>
                    @else
                        <span class="flex items-center">
                            <flux:icon.circle-alert class="size-4 text-red-600 dark:text-red-300" />
                        </span>
                    @endif
                    <span class="block text-sm font-normal">{{ __('lending.deposit') }}</span>
                </div>
            @endif
        </div>
    </x-slot>
    @endif
</flux:kanban.card>
