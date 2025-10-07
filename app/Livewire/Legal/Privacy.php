<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Livewire\Component;

class Privacy extends Component
{
    public function render()
    {
        $privacy = LegalText::where('type', 'privacy')->first();
        return view('livewire.legal.privacy', [
            'privacy' => $privacy,
        ]);
    }
}
