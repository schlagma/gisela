<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Accessibility extends Component
{
    public function render(): View
    {
        $accessibility = LegalText::where('type', 'accessibility')->first();
        if ($accessibility) {
            $accessibility->text_de = strip_tags($accessibility->text_de ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
            $accessibility->text_en = strip_tags($accessibility->text_en ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
            $accessibility->text_nl = strip_tags($accessibility->text_nl ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
        }

        return view('livewire.legal.accessibility', [
            'accessibility' => $accessibility,
        ])->title(__('common.accessibility'));
    }
}
