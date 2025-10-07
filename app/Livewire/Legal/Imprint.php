<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Livewire\Component;

class Imprint extends Component
{
    public function render()
    {
        $imprint = LegalText::where('type', 'imprint')->first();
        return view('livewire.legal.imprint', [
            'imprint' => $imprint,
        ]);
    }
}
