<?php

namespace App\Livewire\Legal;

use App\Models\LegalText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Edit extends Component
{
    /** @var string|null */
    public $imprintText_de;

    /** @var string|null */
    public $imprintText_en;

    /** @var string|null */
    public $imprintText_nl;

    /** @var string|null */
    public $privacyText_de;

    /** @var string|null */
    public $privacyText_en;

    /** @var string|null */
    public $privacyText_nl;

    /** @var string|null */
    public $accessibilityText_de;

    /** @var string|null */
    public $accessibilityText_en;

    /** @var string|null */
    public $accessibilityText_nl;

    public function render(): View
    {
        $this->authorize('legal.update');

        $imprint = LegalText::where('type', 'imprint')->first();
        if ($imprint) {
            $this->imprintText_de = $imprint->text_de;
            $this->imprintText_en = $imprint->text_en;
            $this->imprintText_nl = $imprint->text_nl;
        }

        $privacy = LegalText::where('type', 'privacy')->first();
        if ($privacy) {
            $this->privacyText_de = $privacy->text_de;
            $this->privacyText_en = $privacy->text_en;
            $this->privacyText_nl = $privacy->text_nl;
        }

        $accessibility = LegalText::where('type', 'accessibility')->first();
        if ($accessibility) {
            $this->accessibilityText_de = $accessibility->text_de;
            $this->accessibilityText_en = $accessibility->text_en;
            $this->accessibilityText_nl = $accessibility->text_nl;
        }

        return view('livewire.legal.edit')->title(__('legal.editLegalTexts'));
    }

    public function save(): void
    {
        $this->authorize('legal.update');

        LegalText::updateOrCreate(
            ['type' => 'imprint'],
            [
                'text_de' => $this->imprintText_de,
                'text_en' => $this->imprintText_en,
                'text_nl' => $this->imprintText_nl,
            ],
        )->recordAction('saved');

        LegalText::updateOrCreate(
            ['type' => 'privacy'],
            [
                'text_de' => $this->privacyText_de,
                'text_en' => $this->privacyText_en,
                'text_nl' => $this->privacyText_nl,
            ],
        )->recordAction('saved');

        LegalText::updateOrCreate(
            ['type' => 'accessibility'],
            [
                'text_de' => $this->accessibilityText_de,
                'text_en' => $this->accessibilityText_en,
                'text_nl' => $this->accessibilityText_nl,
            ],
        )->recordAction('saved');

        Flux::toast(variant: 'success', text: __('common.changesSaved'));
    }
}
