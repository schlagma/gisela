<?php

namespace App\Livewire;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CartButton extends Component
{
    #[On('cart-updated')]
    public function render(): Factory|View
    {
        $cart = session()->get('cart');

        return view('livewire.cart-button', [
            'cart' => $cart,
        ]);
    }
}
