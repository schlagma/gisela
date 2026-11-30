<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Imprint extends Component
{
    public function render(): View
    {
        $imprint = LegalText::where('type', 'imprint')->first();
        if ($imprint) {
            $imprint->text_de = strip_tags($imprint->text_de ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
            $imprint->text_en = strip_tags($imprint->text_en ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
            $imprint->text_nl = strip_tags($imprint->text_nl ?? '', '<h1><h2><h3><p><br><ul><ol><li><a><strong><em><u><s><sup><sub><blockquote>');
        }

        return view('livewire.legal.imprint', [
            'imprint' => $imprint,
        ])->title(__('common.imprint'));
    }
}
