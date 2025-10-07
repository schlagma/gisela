<div class="px-6 pt-6 sm:px-8 sm:pt-8 overflow-y-auto h-full">
    <form wire:submit="save" class="flex flex-col h-full">
        <div class="space-y-12">
            <div class="pb-12">
                <flux:heading size="xl">{{ __('inventory.editGroup') }}</flux:heading>

                <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-6">
                    <flux:field>
                        <flux:input label="{{ __('inventory.title') }}" wire:model="title" />
                    </flux:field>
                    <div>
                        <flux:textarea label="{{ __('inventory.description') }}" wire:model="description" />
                    </div>
                    <div>
                        <flux:input label="{{ __('inventory.emailAddress') }}" wire:model="email" />
                    </div>
                    <div>
                        <flux:input label="{{ __('inventory.roles') }}" wire:model="roles" />
                    </div>
                </div>
            </div>
        </div>

        <div class="py-6 -mx-8 mt-auto px-8 flex items-center justify-end gap-x-4 border-t border-zinc-200 dark:border-zinc-900 bg-zinc-100 dark:bg-zinc-800">
            <flux:button wire:navigate href="{{ url()->previous() }}" icon="ban">
                {{ __('common.cancel') }}
            </flux:button>
            <flux:button variant="primary" @click="sendNewPlaceData" icon="save">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </form>
</div>