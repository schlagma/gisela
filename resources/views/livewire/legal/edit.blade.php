<div class="px-6 pt-6 sm:px-8">
    <flux:heading size="xl" class="mb-4">{{ __('common.imprint') }}</flux:heading>

    <div class="grid xl:grid-cols-2 gap-6">
        <flux:field>
            <flux:label>Text (German)</flux:label>
            <flux:editor
                toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                wire:model="imprintText_de"
                class="**:data-[slot=content]:h-[15rem]!"
            />
        </flux:field>
        <flux:field>
            <flux:label>Text (English)</flux:label>
            <flux:editor
                toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                wire:model="imprintText_en"
                class="**:data-[slot=content]:h-[15rem]!"
            />
        </flux:field>
    </div>

    <flux:heading size="xl" class="mt-8 mb-4">{{ __('common.privacyPolicy') }}</flux:heading>

    <div class="grid xl:grid-cols-2 gap-6">
        <flux:field>
            <flux:label>Text (German)</flux:label>
            <flux:editor
                toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                wire:model="privacyText_de"
                class="**:data-[slot=content]:h-[15rem]!"
            />
        </flux:field>
        <flux:field>
            <flux:label>Text (English)</flux:label>
            <flux:editor
                toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                wire:model="privacyText_en"
                class="**:data-[slot=content]:h-[15rem]!"
            />
        </flux:field>
    </div>

    <flux:heading size="xl" class="mt-8 mb-4">{{ __('common.accessibility') }}</flux:heading>

    <div class="grid xl:grid-cols-2 gap-6 pb-8">
        <flux:field>
            <flux:label>Text (German)</flux:label>
            <flux:editor
                toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                wire:model="accessibilityText_de"
                class="**:data-[slot=content]:h-[15rem]!"
            />
        </flux:field>
        <flux:field>
            <flux:label>Text (English)</flux:label>
            <flux:editor
                toolbar="heading | bold italic underline strike | bullet ordered blockquote | link | align"
                wire:model="accessibilityText_en"
                class="**:data-[slot=content]:h-[15rem]!"
            />
        </flux:field>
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
