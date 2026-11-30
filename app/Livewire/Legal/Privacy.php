<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Privacy extends Component
{
    public function render(): View
    {
        $privacy = LegalText::where('type', 'privacy')->first();
        if ($privacy) {
            $privacy->text_de = strip_tags($privacy->text_de ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
            $privacy->text_en = strip_tags($privacy->text_en ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
            $privacy->text_nl = strip_tags($privacy->text_nl ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
        }

        return view('livewire.legal.privacy', [
            'privacy' => $privacy,
        ])->title(__('common.privacyPolicy'));
    }
}
