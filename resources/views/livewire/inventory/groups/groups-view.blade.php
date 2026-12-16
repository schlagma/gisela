<div class="px-6 pt-6 sm:px-8 overflow-y-auto h-full">
    <div class="space-y-12">
        <div class="pb-12">
            <flux:heading size="xl">{{ $group->title }}</flux:heading>

            @canany(['groups.update', 'groups.delete'])
                <div class="mt-6 flex gap-2">
                    <flux:button icon="pencil" wire:navigate href="{{ route('groups-edit', ['id' => $group->id]) }}">
                        {{ __('common.edit') }}
                    </flux:button>
                    <flux:button icon="trash-2" wire:click="checkUsage">
                        {{ __('common.delete') }}
                    </flux:button>
                </div>
            @endcanany

            <div class="mt-8 text-zinc-800 dark:text-white">
                <div class="border-b border-black/10 dark:border-white/10">
                    @if ($group->description != '')
                        <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                            <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.description') }}</div>
                            <div class="sm:pt-3 pb-3 sm:pl-3 pr-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 whitespace-pre-wrap">{{ $group->description }}</div>
                        </div>
                    @endif
                    @if ($group->email != '')
                        <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                            <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.emailAddress') }}</div>
                            <div class="sm:pt-3 pb-3 sm:pl-3 pr-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
                                <flux:link href="mailto:{{ $group->email }}">{{ $group->email }}</flux:link>
                            </div>
                        </div>
                    @endif
                    @can('groups.view-roles')
                        <div class="grid sm:grid-cols-[12rem_1fr] border-t border-black/10 dark:border-white/10">
                            <div class="py-3 px-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300 font-bold">{{ __('inventory.roles') }}</div>
                            <div class="sm:pt-3 pb-3 sm:pl-3 pr-3 first:ps-0 last:pe-0 text-zinc-800 dark:text-zinc-300">
                                <div class="flex flex-wrap gap-2">
                                    @foreach($roles as $role)
                                        <flux:badge>{{ $role->role }}</flux:badge>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <x-group-check-usage-modal :items="$items" :lendings="$lendings" :groupTitle="$group->title" />

    <flux:modal name="delete" class="md:w-96">
        <div class="space-y-6">
            <flux:heading size="lg" class="modal-header">{{ __('common.delete') }}</flux:heading>

            <div class="overflow-y-auto">
                <flux:text class="mb-6">{{ __('inventory.deleteGroupDialogQuestion', ['group' => $group->title]) }}</flux:text>
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button variant="primary" icon="trash-2" wire:click="delete">{{ __('common.delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
