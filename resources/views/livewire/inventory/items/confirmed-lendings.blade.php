<div>
    <flux:modal.trigger name="confirmed-lendings">
        <flux:button icon="calendar-range" title="{{ __('inventory.confirmedLendings') }}" aria-label="{{ __('inventory.confirmedLendings') }}" />
    </flux:modal.trigger>

    <flux:modal name="confirmed-lendings" variant="flyout" class="w-full sm:w-[56rem] p-6!">
        <flux:heading size="lg" class="modal-header">{{ __('inventory.confirmedLendings') }}</flux:heading>
        <div wire:ignore x-data="lendingsCalendar(@js($lendings), @js(app()->getLocale()))"></div>
    </flux:modal>
</div>
