<div class="px-6 pt-6 sm:px-8 sm:pt-8 overflow-y-auto h-full">
    <div class="space-y-12">
        <div class="pb-12">
            <h1 class="text-2xl font-semibold leading-6 text-zinc-800 dark:text-white">{{ $group->title }}</h1>

            <div class="mt-6 flex gap-2">
                @canany(['admin', 'hv'], Auth::user())
                    <flux:button icon="pencil" wire:navigate href="{{ route('groups-edit', ['id' => $group->id]) }}">
                        {{ __('common.edit') }}
                    </flux:button>
                @endcanany
            </div>

            <div class="mt-8 text-zinc-800 dark:text-white">
                    <div class="border-b border-black/10 dark:border-white/10">
                        @if ($group->description != '')
                        <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                            <div class="pl-1.5 pr-3 pt-2 sm:py-2 font-bold">{{ __('inventory.description') }}</div>
                            <div class="pl-1.5 sm:pl-0 whitespace-pre-wrap py-2">{{ $group->description }}</div>
                        </div>
                        @endif
                        @if ($group->email != '')
                        <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                            <div class="pl-1.5 pr-3 pt-2 sm:py-2 font-bold">{{ __('inventory.emailAddress') }}</div>
                            <div class="pl-1.5 sm:pl-0 py-2">
                                <flux:link href="mailto:{{ $group->email }}">{{ $group->email }}</flux:link>
                            </div>
                        </div>
                        @endif
                        @if ($group->roles != '')
                            @can('editor', Auth::user())
                                <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                                    <div class="pl-1.5 pr-3 pt-2 sm:py-2 font-bold">{{ __('inventory.roles') }}</div>
                                    <div class="pl-1.5 sm:pl-0 py-2">
                                        @foreach(json_decode($group->roles) as $role)
                                            <flux:badge>{{ $role }}</flux:badge>
                                        @endforeach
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
