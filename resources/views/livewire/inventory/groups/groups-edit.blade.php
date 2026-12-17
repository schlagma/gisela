<div class="px-6 pt-6 sm:px-8 overflow-y-auto flex flex-col h-full">
    <flux:heading size="xl">{{ __('inventory.editGroup') }}</flux:heading>

    <div class="space-y-12">
        <div class="grid xl:grid-cols-2 gap-6 mb-8">
            <div>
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
                    <flux:field>
                        <flux:label>{{ __('inventory.emailLanguage') }}</flux:label>
                        <flux:select variant="listbox" wire:model="locale">
                            <flux:select.option value="">{{ __('inventory.defaultLanguage', ['language' => __('inventory.languages.'.config('app.email_locales.default'))]) }}</flux:select.option>
                            @foreach(config('app.available_locales') as $availableLocale)
                                <flux:select.option value="{{ $availableLocale }}">{{ __('inventory.languages.'.$availableLocale) }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="locale" />
                    </flux:field>
                </div>
            </div>

            <div class="mt-8">
                <ui-label class="text-sm">{{ __('inventory.roles') }}</ui-label>

                @if(count($roles) > 0)
                    <div class="mb-4 flex flex-wrap gap-3">
                        @foreach($roles as $role)
                            <flux:input.group class="w-auto!">
                                <flux:input.group.prefix size="sm" class="rounded-l-md">{{ $role->role }}</flux:input.group.prefix>
                                @can('groups.update-roles')
                                    <flux:button
                                        icon="x"
                                        size="sm"
                                        title="{{ __('inventory.removeRole') }}"
                                        wire:click="prepareRemoveRole({{ $role->id }})"
                                        class="cursor-pointer"
                                    />
                                @endcan
                            </flux:input.group>
                        @endforeach
                    </div>
                @endif

                @can('groups.update-roles')
                    <flux:input.group>
                        <flux:input placeholder="{{ __('inventory.role') }}" wire:model="newRole" />
                        <flux:button
                            icon="plus"
                            title="{{ __('inventory.addRole') }}"
                            wire:click="addRole"
                            class="cursor-pointer"
                        />
                    </flux:input.group>
                @endcan
            </div>
        </div>
    </div>

    <x-page-footer>
        <flux:button wire:navigate href="{{ url()->previous() }}" icon="ban">
            {{ __('common.cancel') }}
        </flux:button>
        <flux:button variant="primary" wire:click="save" icon="save">
            {{ __('common.save') }}
        </flux:button>
    </x-page-footer>

    @can('groups.update-roles')
        <x-confirm-modal
            name="remove-role"
            :heading="__('inventory.removeRole')"
            :question="__('inventory.removeRoleDialogQuestion', ['role' => $roleToRemoveName])"
            :button="__('common.remove')"
            action="removeRole({{ $roleToRemoveId }})"
        />
    @endcan
</div>