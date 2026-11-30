<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Flux\Flux;
use Livewire\Component;

class Edit extends Component
{
    public $imprintText_de;
    public $imprintText_en;
    public $imprintText_nl;

    public $privacyText_de;
    public $privacyText_en;
    public $privacyText_nl;

    public $accessibilityText_de;
    public $accessibilityText_en;
    public $accessibilityText_nl;

    public function render()
    {
        $this->authorize('legal.update');

        $imprint = LegalText::where('type', 'imprint')->first();
        if($imprint) {
            $this->imprintText_de = $imprint->text_de;
            $this->imprintText_en = $imprint->text_en;
            $this->imprintText_nl = $imprint->text_nl;
        }

        $privacy = LegalText::where('type', 'privacy')->first();
        if($privacy) {
            $this->privacyText_de = $privacy->text_de;
            $this->privacyText_en = $privacy->text_en;
            $this->privacyText_nl = $privacy->text_nl;
        }

        $accessibility = LegalText::where('type', 'accessibility')->first();
        if($accessibility) {
            $this->accessibilityText_de = $accessibility->text_de;
            $this->accessibilityText_en = $accessibility->text_en;
            $this->accessibilityText_nl = $accessibility->text_nl;
        }

        return view('livewire.legal.edit')->title(__('legal.editLegalTexts'));
    }

    public function save()
    {
        $this->authorize('legal.update');

        LegalText::updateOrCreate(
            ['type' => 'imprint'],
            [
                'text_de' => $this->imprintText_de,
                'text_en' => $this->imprintText_en,
                'text_nl' => $this->imprintText_nl,
            ],
        );

        LegalText::updateOrCreate(
            ['type' => 'privacy'],
            [
                'text_de' => $this->privacyText_de,
                'text_en' => $this->privacyText_en,
                'text_nl' => $this->privacyText_nl,
            ],
        );

        LegalText::updateOrCreate(
            ['type' => 'accessibility'],
            [
                'text_de' => $this->accessibilityText_de,
                'text_en' => $this->accessibilityText_en,
                'text_nl' => $this->accessibilityText_nl,
            ],
        );

        Flux::toast(variant: 'success', text: __('common.changesSaved'));
    }
}
