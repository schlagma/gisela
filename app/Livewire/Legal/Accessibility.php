<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use App\Support\RichText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Accessibility extends Component
{
    public function render(): View
    {
        $accessibility = LegalText::where('type', 'accessibility')->first();
        if ($accessibility) {
            $accessibility->text_de = RichText::sanitizeDocument($accessibility->text_de);
            $accessibility->text_en = RichText::sanitizeDocument($accessibility->text_en);
            $accessibility->text_nl = RichText::sanitizeDocument($accessibility->text_nl);
        }

        return view('livewire.legal.accessibility', [
            'accessibility' => $accessibility,
        ])->title(__('common.accessibility'));
    }
}
