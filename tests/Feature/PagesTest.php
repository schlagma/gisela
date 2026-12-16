<?php

use App\Livewire\Inventory\Items\ConfirmedLendings;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();

    $category = Category::create(['title' => 'Category']);
    $place = Place::create(['title' => 'Place']);
    $group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    $item = Item::create([
        'title' => 'Item',
        'category' => $category->id,
        'place' => $place->id,
        'group' => $group->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $admin = User::factory()->withGroups(['admin'])->create();
    $lending = LendingRequest::create([
        'user_id' => $admin->id,
        'name' => $admin->name,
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

    $this->admin = $admin;
    $this->ids = ['category' => $category->id, 'place' => $place->id, 'group' => $group->id, 'item' => $item->id, 'lending' => $lending->id];
});

dataset('pages with a record', [
    ['items-view', 'item'],
    ['items-edit', 'item'],
    ['groups-view', 'group'],
    ['groups-edit', 'group'],
    ['places-view', 'place'],
    ['places-edit', 'place'],
    ['categories-edit', 'category'],
    ['lending-view', 'lending'],
    ['lending-edit', 'lending'],
    ['lending-edit-items', 'lending'],
]);

test('pages of a record render with their breadcrumbs', function (string $route, string $record): void {
    $this->actingAs($this->admin)
        ->get(route($route, ['id' => $this->ids[$record]]))
        ->assertOk();
})->with('pages with a record');

test('confirmed lendings are shown for borrowable items only', function (): void {
    $this->actingAs($this->admin)
        ->get(route('items-view', ['id' => $this->ids['item']]))
        ->assertSee('data-modal="confirmed-lendings"', false);

    Item::where('id', $this->ids['item'])->update(['borrowable' => false]);

    $this->get(route('items-view', ['id' => $this->ids['item']]))
        ->assertOk()
        ->assertDontSee('data-modal="confirmed-lendings"', false);
});

test('confirmed lendings include the day of return', function (): void {
    LendingRequest::where('id', $this->ids['lending'])->update(['status' => '3']);
    DB::table('lending_items')->insert(['lending' => $this->ids['lending'], 'item' => $this->ids['item'], 'number' => 1]);

    $lendings = Livewire::actingAs($this->admin)
        ->test(ConfirmedLendings::class, ['id' => $this->ids['item']])
        ->viewData('lendings');

    expect($lendings)->toHaveCount(1)
        ->and($lendings[0]['end'])->toBe('2026-12-03');
});

test('non-numeric ids are not found', function (): void {
    $this->actingAs($this->admin)
        ->get('/inventory/items/abc/view')
        ->assertNotFound();
});
