<flux:button
    variant="ghost"
    icon="shopping-cart"
    wire:navigate
    href="{{ route('lending-new') }}"
    title="Ausleihe-Warenkorb"
    class="pr-2!"
>
    <flux:badge variant="solid" size="sm">
        {{ $cart ? count($cart) : 0 }}
    </flux:badge>
</flux:button>