<div class="px-8 pt-8 overflow-y-auto h-full">
    <form wire:submit="save" class="flex flex-col h-full">
        <div class="space-y-12">
            <div class="pb-12">
                <h1 class="text-2xl font-semibold leading-6 text-gray-900 dark:text-white">{{ __('inventory.addGroup') }}</h1>

                <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-6">
                    <flux:field class="col-span-full">
                        <flux:label>{{ __('inventory.title') }}</flux:label>
                        <flux:input wire:model="title" autofocus />
                    </flux:field>

                    <flux:field class="col-span-full">
                        <flux:label>{{ __('inventory.description') }}</flux:label>
                        <flux:textarea wire:model="description" />
                    </flux:field>

                    <flux:field class="col-span-full">
                        <flux:label>{{ __('inventory.emailAddress') }}</flux:label>
                        <flux:input type="email" wire:model.live="email" />
                    </flux:field>

                    <flux:field class="col-span-full">
                        <flux:label>{{ __('inventory.roles') }}</flux:label>
                        <flux:input wire:model="roles" />
                    </flux:field>
                </div>
            </div>
        </div>

        <div class="py-6 -mx-8 mt-auto px-8 flex items-center justify-end gap-x-4 border-t border-zinc-200 dark:border-zinc-900 bg-zinc-100 dark:bg-zinc-800">
            <flux:button icon="ban" wire:navigate href="{{ url()->previous() }}">
                {{ __('common.cancel') }}
            </flux:button>
            <flux:button variant="primary" icon="save" type="submit">
                {{ __('common.add') }}
            </flux:button>
        </div>
    </form>
</div>