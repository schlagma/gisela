@props(['name', 'heading', 'question', 'button', 'action', 'icon' => 'trash-2'])

<flux:modal :name="$name" class="md:w-96">
    <div class="space-y-6">
        <flux:heading size="lg" class="modal-header">{{ $heading }}</flux:heading>

        <flux:text class="break-words">{{ $question }}</flux:text>

        <div class="flex">
            <flux:spacer />
            <flux:button variant="primary" :icon="$icon" wire:click="{{ $action }}">{{ $button }}</flux:button>
        </div>
    </div>
</flux:modal>
