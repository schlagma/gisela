<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Livewire\Component;

class Accessibility extends Component
{
    public function render()
    {
        $accessibility = LegalText::where('type', 'accessibility')->first();
        return view('livewire.legal.accessibility', [
            'accessibility' => $accessibility,
        ]);
    }
}
