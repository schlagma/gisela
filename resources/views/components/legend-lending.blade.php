<flux:heading size="lg" class="modal-header">{{ __('common.legend') }}</flux:heading>
<div class="grid gap-3">
    <div class="col-span-1 flex rounded-md border border-solid border-zinc-300 dark:border-zinc-700 overflow-hidden transition ease-in-out duration-300 dark:bg-zinc-800">
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-zinc-700 dark:bg-zinc-400"></div>
        <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
            <div class="flex-1 truncate px-4 py-2">
                <span class="block dark:text-white">{{ __('lending.submitted') }}</span>
            </div>
        </div>
    </div>
    <div class="col-span-1 flex rounded-md border border-solid border-zinc-300 dark:border-zinc-700 overflow-hidden transition ease-in-out duration-300 dark:bg-zinc-800">
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-amber-600"></div>
        <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
            <div class="flex-1 truncate px-4 py-2">
                <span class="block dark:text-white">{{ __('lending.inProcess') }}</span>
            </div>
        </div>
    </div>
    <div class="col-span-1 flex rounded-md border border-solid border-zinc-300 dark:border-zinc-700 overflow-hidden transition ease-in-out duration-300 dark:bg-zinc-800">
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-green-600"></div>
        <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
            <div class="flex-1 truncate px-4 py-2">
                <span class="block dark:text-white">{{ __('lending.ready') }}</span>
            </div>
        </div>
    </div>
    <div class="col-span-1 flex rounded-md border border-solid border-zinc-300 dark:border-zinc-700 overflow-hidden transition ease-in-out duration-300 dark:bg-zinc-800">
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-sky-600"></div>
        <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
            <div class="flex-1 truncate px-4 py-2">
                <span class="block dark:text-white">{{ __('lending.borrowed') }}</span>
            </div>
        </div>
    </div>
    <div class="col-span-1 flex rounded-md border border-solid border-zinc-300 dark:border-zinc-700 overflow-hidden transition ease-in-out duration-300 dark:bg-zinc-800">
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-purple-700"></div>
        <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
            <div class="flex-1 truncate px-4 py-2">
                <span class="block dark:text-white">{{ __('lending.returned') }}</span>
            </div>
        </div>
    </div>
    <div class="col-span-1 flex rounded-md border border-solid border-zinc-300 dark:border-zinc-700 overflow-hidden transition ease-in-out duration-300 dark:bg-zinc-800">
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-pink-700"></div>
        <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
            <div class="flex-1 truncate px-4 py-2">
                <span class="block dark:text-white">{{ __('lending.rejected') }}</span>
            </div>
        </div>
    </div>
    <div class="col-span-1 flex rounded-md border border-solid border-zinc-300 dark:border-zinc-700 overflow-hidden transition ease-in-out duration-300 dark:bg-zinc-800">
        <div class="flex w-1.5 shrink-0 items-top pt-3 justify-center font-medium text-white bg-red-700"></div>
        <div class="flex flex-1 items-center justify-between truncate rounded-r-md dark:text-white">
            <div class="flex-1 truncate px-4 py-2">
                <span class="block dark:text-white">{{ __('lending.withdrawn') }}</span>
            </div>
        </div>
    </div>
</div>