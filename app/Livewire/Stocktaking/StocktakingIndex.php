<?php

namespace App\Livewire\Stocktaking;

use Livewire\Component;

class StocktakingIndex extends Component
{
    public function render()
    {
        $this->authorize('items.stocktaking');

        return view('livewire.stocktaking.stocktaking-index');
    }
}
