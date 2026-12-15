<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use App\Support\RichText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Privacy extends Component
{
    public function render(): View
    {
        $privacy = LegalText::where('type', 'privacy')->first();
        if ($privacy) {
            $privacy->text_de = RichText::sanitizeDocument($privacy->text_de);
            $privacy->text_en = RichText::sanitizeDocument($privacy->text_en);
            $privacy->text_nl = RichText::sanitizeDocument($privacy->text_nl);
        }

        return view('livewire.legal.privacy', [
            'privacy' => $privacy,
        ])->title(__('common.privacyPolicy'));
    }
}
