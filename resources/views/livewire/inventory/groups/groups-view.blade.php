<div class="px-6 pt-6 sm:px-8 overflow-y-auto h-full">
    <div class="space-y-12">
        <div class="pb-12">
            <flux:heading size="xl">{{ $group->title }}</flux:heading>

            @canany(['admin', 'hv'], Auth::user())
                <div class="mt-6 flex gap-2">
                    <flux:button icon="pencil" wire:navigate href="{{ route('groups-edit', ['id' => $group->id]) }}">
                        {{ __('common.edit') }}
                    </flux:button>
                </div>
            @endcanany

            <div class="mt-8 text-zinc-800 dark:text-white">
                    <div class="border-b border-black/10 dark:border-white/10">
                        @if ($group->description != '')
                            <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                                <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.description') }}</div>
                                <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 whitespace-pre-wrap">{{ $group->description }}</div>
                            </div>
                        @endif
                        @if ($group->email != '')
                            <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                                <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.emailAddress') }}</div>
                                <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
                                    <flux:link href="mailto:{{ $group->email }}">{{ $group->email }}</flux:link>
                                </div>
                            </div>
                        @endif
                        @if ($group->roles != '')
                            @can('editor', Auth::user())
                                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                                    <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.roles') }}</div>
                                    <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
                                        <div class="flex flex-wrap gap-2">
                                            @foreach(json_decode($group->roles) as $role)
                                                <flux:badge>{{ $role }}</flux:badge>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
