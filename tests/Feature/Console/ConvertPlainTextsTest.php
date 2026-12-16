<?php

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->createItem = fn (string $description): Item => Item::create([
        'title' => 'Beamer', 'description' => $description,
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'group' => Group::create(['title' => 'Group', 'email' => 'group@example.org'])->id,
        'number' => 1,
        'project' => '[]', 'receipt' => '[]', 'image' => '[]', 'borrowable' => true,
    ]);
});

test('texts are converted to the format of the editor', function (string $text, string $html): void {
    $item = ($this->createItem)($text);

    Artisan::call('app:convert-plain-texts');
    expect(Artisan::output())->toContain('1 texts converted.');
    expect($item->refresh()->description)->toBe($html);

    // Running it again must not change the result
    Artisan::call('app:convert-plain-texts');
    expect(Artisan::output())->toContain('0 texts converted.');
    expect($item->refresh()->description)->toBe($html);
})->with([
    'single line' => ['Mit Tasche', '<p>Mit Tasche</p>'],
    'line breaks' => ["Mit Tasche\r\nund Kabel\n", '<p>Mit Tasche<br>und Kabel</p>'],
    'paragraphs' => ["Eins\r\n\r\nZwei\n \n\nDrei", '<p>Eins</p><p>Zwei</p><p>Drei</p>'],
    'special characters' => ['Ton & Licht, < 5 kg, "neu"', '<p>Ton &amp; Licht, &lt; 5 kg, "neu"</p>'],
    'entities' => ['Ton &amp; Licht', '<p>Ton &amp; Licht</p>'],
    'inline HTML' => ["<b>Achtung</b><br />\nschwer<br>groß", '<p><strong>Achtung</strong><br>schwer<br>groß</p>'],
]);

test('texts from the editor and empty texts are not changed', function (string $text): void {
    $item = ($this->createItem)($text);

    Artisan::call('app:convert-plain-texts');
    expect(Artisan::output())->toContain('0 texts converted.');

    expect($item->refresh()->description)->toBe($text);
})->with([
    'paragraphs' => "<p>Eins</p>\n<p>Zwei</p>",
    'list' => '<ul><li><p>Eins</p></li></ul>',
    'empty' => '',
    'space' => ' ',
]);

test('a dry run shows the changes without saving them', function (): void {
    $item = ($this->createItem)('Ton & Licht');

    Artisan::call('app:convert-plain-texts --dry-run');
    expect(Artisan::output())->toContain('<p>Ton &amp; Licht</p>', '1 texts would be converted.');

    expect($item->refresh()->description)->toBe('Ton & Licht');
});

test('texts of groups remain plain text', function (): void {
    DB::table('groups')->insert(['title' => 'Technik', 'description' => "Ton &\nLicht", 'email' => '']);

    Artisan::call('app:convert-plain-texts');

    expect(DB::table('groups')->value('description'))->toBe("Ton &\nLicht");
});
