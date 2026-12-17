<div class="px-6 pt-6 sm:px-8 overflow-y-auto h-full">
    <div class="flex flex-col h-full">
        <div class="space-y-12">
            <div class="pb-12">
                <flux:heading size="xl">{{ __('inventory.addGroup') }}</flux:heading>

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
                        <flux:error name="email" />
                    </flux:field>

                    <flux:field class="col-span-full">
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
        </div>

        <x-page-footer>
            <flux:button icon="ban" wire:navigate href="{{ url()->previous() }}">
                {{ __('common.cancel') }}
            </flux:button>
            <flux:button variant="primary" icon="save" wire:click="save">
                {{ __('common.add') }}
            </flux:button>
        </x-page-footer>
    </form>
</div>