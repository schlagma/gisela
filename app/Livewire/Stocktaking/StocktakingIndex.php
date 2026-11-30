<?php

namespace App\Livewire\Stocktaking;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class StocktakingIndex extends Component
{
    public function render(): Factory|View
    {
        $this->authorize('items.stocktaking');

        return view('livewire.stocktaking.stocktaking-index');
    }
}
