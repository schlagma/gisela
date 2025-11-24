<a
    wire:navigate
    href="{{ route('lending-view', ['id' => $item->id]) }}"
    class="flex rounded-md shadow-xs border border-solid border-zinc-200 dark:border-zinc-700 overflow-hidden bg-white hover:bg-zinc-100 transition ease-in-out duration-300 dark:bg-zinc-800 dark:hover:bg-zinc-700"
>
    @if($item->status == 1)
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-zinc-700 dark:bg-zinc-400"></div>
    @elseif($item->status == 2)
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-amber-600"></div>
    @elseif($item->status == 3)
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-green-600"></div>
    @elseif($item->status == 4)
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-sky-600"></div>
    @elseif($item->status == 5)
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-purple-700"></div>
    @elseif($item->status == 6)
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-pink-700"></div>
    @elseif($item->status == 7)
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-red-700"></div>
    @endif

    <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
        <div class="flex-1 truncate px-4 py-2">
            <span class="block font-semibold dark:text-white mb-1.5">{{ $item->project_name }}</span>
            <span class="block text-sm font-normal overflow-hidden text-ellipsis mb-0.5">{{ $item->group_name }} <span aria-hidden="true"><flux:icon.arrow-right class="size-4 inline-block" /></span><span class="sr-only">{{ __('lending.to') }}</span> @if($item->organization){{ $item->organization }}@else{{ $item->name }}@endif</span>
            <span class="block text-sm font-normal">{{ $item->project_begin }} &ndash; {{ $item->project_end }}</span>

            @if($item->status == 2)
                <div class="grid grid-cols-[auto_1fr_auto_1fr] gap-x-1.5 gap-y-1 mt-1.5">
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

            @if($item->status == 3 && $item->deposit > 0)
                <div class="grid grid-cols-[auto_1fr] gap-x-1.5 gap-y-1 mt-1.5">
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
    </div>
</a>