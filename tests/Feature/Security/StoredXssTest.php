<?php

use App\Livewire\Inventory\Items\ItemsView;
use App\Livewire\Legal\Imprint;
use App\Livewire\Lending\LendingsEdit;
use App\Livewire\Lending\LendingsView;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\LegalText;
use App\Models\LendingMessage;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use App\Support\RichText;
use Livewire\Livewire;

const XSS_PAYLOAD = '<p x-init="evil()" wire:init="setHvOk" onmouseover="evil()">kept <strong>text</strong></p>'
    .'<a href="javascript:evil()">link</a><script>evil()</script><img src="x" onerror="evil()">';

/**
 * @param  array<string, mixed>  $attributes
 */
function lendingWithContent(array $attributes): LendingRequest
{
    $group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);

    return LendingRequest::create($attributes + [
        'user_id' => User::factory()->create()->id,
        'name' => 'Applicant',
        'email' => 'applicant@example.org',
        'address' => 'Street 1',
        'project_name' => 'Project',
        'project_description' => 'Description',
        'project_begin' => '2026-12-01',
        'project_end' => '2026-12-02',
        'pickup' => '2026-12-01 10:00',
        'return' => '2026-12-02 10:00',
        'terms_accepted' => true,
        'group_id' => $group->id,
        'status' => '1',
    ]);
}

test('rich text of a lending request cannot run code for its reviewers', function (): void {
    $lending = lendingWithContent([
        'project_description' => XSS_PAYLOAD,
        'pickup_notes' => XSS_PAYLOAD,
        'return_notes' => XSS_PAYLOAD,
        'notes' => XSS_PAYLOAD,
        'reject_reason' => XSS_PAYLOAD,
    ]);
    LendingMessage::create([
        'lending' => $lending->id,
        'name' => 'Applicant',
        'user_id' => $lending->user_id,
        'date' => now(),
        'text' => XSS_PAYLOAD,
    ]);

    $component = Livewire::actingAs(User::factory()->withGroups(['hv'])->create())
        ->test(LendingsView::class, ['id' => $lending->id])
        ->assertDontSee('evil()', false)
        ->assertDontSee('wire:init', false);

    // Project description, all notes, reject reason and message are still shown
    expect(substr_count($component->html(), '<p>kept <strong>text</strong></p>'))->toBeGreaterThanOrEqual(6);
});

test('the project name cannot break out of the Alpine expression', function (): void {
    $name = "P'+evil()+'";
    $lending = lendingWithContent(['project_name' => $name]);

    $html = Livewire::actingAs(User::factory()->withGroups(['hv'])->create())
        ->test(LendingsEdit::class, ['id' => $lending->id])
        ->html();

    $document = new DOMDocument;
    @$document->loadHTML($html);
    $expressions = [];
    foreach (new DOMXPath($document)->query('//*[@x-data]') ?: [] as $element) {
        if ($element instanceof DOMElement && str_contains($element->getAttribute('x-data'), 'project_name')) {
            $expressions[] = $element->getAttribute('x-data');
        }
    }

    // What Alpine evaluates is a single string literal with escaped quotes
    expect($expressions)->toBe(["{ project_name: 'P\\u0027+evil()+\\u0027' }"]);
});

test('the description of an item cannot run code', function (): void {
    $item = Item::create([
        'title' => 'Item',
        'description' => XSS_PAYLOAD,
        'condition' => XSS_PAYLOAD,
        'group' => Group::create(['title' => 'Group', 'email' => 'group@example.org'])->id,
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'number' => 1,
        'borrowable' => true,
        'project' => '[]',
        'receipt' => '[]',
        'image' => '[]',
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(ItemsView::class, ['id' => $item->id])
        ->assertSee('<p>kept <strong>text</strong></p>', false)
        ->assertDontSee('evil()', false)
        ->assertDontSee('wire:init', false);
});

test('legal texts cannot run code', function (): void {
    LegalText::create(['type' => 'imprint', 'text_de' => XSS_PAYLOAD, 'text_en' => XSS_PAYLOAD, 'text_nl' => XSS_PAYLOAD]);

    Livewire::test(Imprint::class)
        ->assertSee('<p>kept <strong>text</strong></p>', false)
        ->assertDontSee('evil()', false)
        ->assertDontSee('wire:init', false);
});

test('the formatting of the editor is kept', function (string $html): void {
    expect(RichText::sanitize($html))->toBe($html);
})->with([
    '<p><strong>a</strong> <em>b</em> <u>c</u> <s>d</s> <sup>e</sup> <sub>f</sub></p>',
    '<ul><li><p>a</p></li></ul><ol><li><p>b</p></li></ol>',
    '<p><a href="https://example.org/?a&#61;1" target="_blank" rel="noopener">a</a></p>',
    '<p><a href="mailto:a&#64;example.org">a</a> <a href="/lending/1">b</a></p>',
]);

test('legal texts keep headings, quotes and alignment, but no other styles', function (): void {
    expect(RichText::sanitizeDocument('<h2 style="text-align: center">a</h2><blockquote><p>b</p></blockquote>'))
        ->toBe('<h2 style="text-align: center">a</h2><blockquote><p>b</p></blockquote>')
        ->and(RichText::sanitizeDocument('<p style="position: fixed; inset: 0">a</p>'))->toBe('<p>a</p>');
});

test('long texts are not cut off and empty ones are accepted', function (): void {
    $html = '<p>'.str_repeat('a', 50_000).'</p>';

    expect(RichText::sanitizeDocument($html))->toBe($html)
        ->and(RichText::sanitize(null))->toBe('');
});
