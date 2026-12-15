<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use App\Support\RichText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Imprint extends Component
{
    public function render(): View
    {
        $imprint = LegalText::where('type', 'imprint')->first();
        if ($imprint) {
            $imprint->text_de = RichText::sanitizeDocument($imprint->text_de);
            $imprint->text_en = RichText::sanitizeDocument($imprint->text_en);
            $imprint->text_nl = RichText::sanitizeDocument($imprint->text_nl);
        }

        return view('livewire.legal.imprint', [
            'imprint' => $imprint,
        ])->title(__('common.imprint'));
    }
}
