<?php

use App\Livewire\Legal\Edit;
use App\Models\LegalText;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->admin = User::factory()->withGroups(['admin'])->create();
    $this->texts = [];
    foreach (['imprint', 'privacy', 'accessibility'] as $type) {
        foreach (['de', 'en', 'nl'] as $language) {
            $this->texts[$type.'Text_'.$language] = '<p>'.$type.' '.$language.'</p>';
        }
    }
});

test('legal texts are saved and shown on their pages', function (): void {
    Livewire::actingAs($this->admin)->test(Edit::class)->update([['method' => 'save', 'params' => [], 'path' => '']], $this->texts);

    expect(LegalText::count())->toBe(3);
    foreach (['imprint', 'privacy', 'accessibility'] as $type) {
        $this->get(route($type))->assertOk()->assertSee('<p>'.$type.' '.app()->getLocale().'</p>', false);
    }
});

test('saving again changes the existing texts', function (): void {
    $save = [['method' => 'save', 'params' => [], 'path' => '']];
    $page = Livewire::actingAs($this->admin)->test(Edit::class)->update($save, $this->texts);

    $page->update($save, ['privacyText_de' => '<p>Changed</p>'])->assertSet('privacyText_de', '<p>Changed</p>');

    expect(LegalText::count())->toBe(3)
        ->and(LegalText::where('type', 'privacy')->sole()->only(['text_de', 'text_en']))
        ->toBe(['text_de' => '<p>Changed</p>', 'text_en' => '<p>privacy en</p>'])
        ->and(LegalText::where('type', 'imprint')->sole()->text_de)->toBe('<p>imprint de</p>');
});

test('stored legal texts are loaded into the form', function (): void {
    LegalText::create(['type' => 'imprint', 'text_de' => '<p>Stored</p>']);

    Livewire::actingAs($this->admin)
        ->test(Edit::class)
        ->assertSet('imprintText_de', '<p>Stored</p>')
        ->assertSet('privacyText_de', null);
});

test('legal texts cannot be saved after losing the permission', function (): void {
    $page = Livewire::actingAs($this->admin)->test(Edit::class);
    $this->actingAs(User::factory()->create());

    $page->call('save')->assertForbidden();
    expect(LegalText::count())->toBe(0);
});
