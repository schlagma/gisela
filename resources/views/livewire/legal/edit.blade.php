<div class="px-6 pt-6 sm:px-8">
    <div class="grid xl:grid-cols-2 gap-x-6 gap-y-10 mb-8">
        <div>
            <flux:heading size="xl" class="mb-4">{{ __('common.imprint') }}</flux:heading>

            <flux:tab.group>
                <flux:tabs scrollable scrollable:fade>
                    <flux:tab name="de">Deutsch (DE)</flux:tab>
                    <flux:tab name="en">English (EN)</flux:tab>
                    <flux:tab name="nl">Nederlands (NL)</flux:tab>
                </flux:tabs>

                <flux:tab.panel name="de">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="imprintText_de"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
                <flux:tab.panel name="en">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="imprintText_en"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
                <flux:tab.panel name="nl">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="imprintText_nl"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
            </flux:tab.group>
        </div>

        <div>
            <flux:heading size="xl" class="mb-4">{{ __('common.privacyPolicy') }}</flux:heading>

            <flux:tab.group>
                <flux:tabs scrollable scrollable:fade>
                    <flux:tab name="de">Deutsch (DE)</flux:tab>
                    <flux:tab name="en">English (EN)</flux:tab>
                    <flux:tab name="nl">Nederlands (NL)</flux:tab>
                </flux:tabs>

                <flux:tab.panel name="de">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="privacyText_de"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
                <flux:tab.panel name="en">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="privacyText_en"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
                <flux:tab.panel name="nl">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="privacyText_nl"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
            </flux:tab.group>
        </div>
        
        <div>
            <flux:heading size="xl" class="mb-4">{{ __('common.accessibility') }}</flux:heading>

            <flux:tab.group>
                <flux:tabs scrollable scrollable:fade>
                    <flux:tab name="de">Deutsch (DE)</flux:tab>
                    <flux:tab name="en">English (EN)</flux:tab>
                    <flux:tab name="nl">Nederlands (NL)</flux:tab>
                </flux:tabs>

                <flux:tab.panel name="de">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="accessibilityText_de"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
                <flux:tab.panel name="en">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="accessibilityText_en"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
                <flux:tab.panel name="nl">
                    <flux:editor
                        toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                        wire:model="accessibilityText_nl"
                        class="**:data-[slot=content]:h-[15rem]!"
                    />
                </flux:tab.panel>
            </flux:tab.group>
        </div>
    </div>

    <div class="py-6 -mx-8 mt-auto px-8 flex items-center justify-end gap-x-4 border-t border-zinc-200 dark:border-zinc-900 bg-zinc-100 dark:bg-zinc-800">
        <flux:button icon="ban" wire:navigate href="{{ url()->previous() }}">
            {{ __('common.cancel') }}
        </flux:button>
        <flux:button variant="primary" icon="save" wire:click="save">
            {{ __('common.save') }}
        </flux:button>
    </div>
</div>
