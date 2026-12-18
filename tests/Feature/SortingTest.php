<?php

use App\Livewire\Inventory\Categories\CategoriesIndex;
use App\Livewire\Inventory\Groups\GroupsIndex;
use App\Livewire\Inventory\Items\ItemsIndex;
use App\Livewire\Inventory\Items\ItemsRetired;
use App\Livewire\Inventory\Places\PlacesIndex;
use App\Livewire\Inventory\TechnicalInspection;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->withGroups(['admin'])->create());

    $this->createItem = function (string $title, string $category, string $place, string $group, array $attributes = []): Item {
        return Item::create($attributes + [
            'title' => $title,
            'category' => Category::firstOrCreate(['title' => $category])->id,
            'place' => Place::firstOrCreate(['title' => $place])->id,
            'group' => Group::firstOrCreate(['title' => $group], ['email' => strtolower($group).'@example.org'])->id,
            'number' => 1,
            'project' => '[]',
            'receipt' => '[]',
            'borrowable' => true,
            'image' => '[]',
        ]);
    };
});

test('categories, groups and places are sorted by title, then by the chosen column', function (string $component, string $model, string $view): void {
    $model::create(['title' => 'Beta', 'description' => 'One', 'email' => 'b@example.org']);
    $model::create(['title' => 'Alpha', 'description' => 'Two', 'email' => 'a@example.org']);

    $page = Livewire::test($component);
    $titles = fn (): array => $page->viewData($view)->pluck('title')->all();

    expect($titles())->toBe(['Alpha', 'Beta']);
    $page->call('sort', 'title');
    expect($titles())->toBe(['Beta', 'Alpha']);
    $page->call('sort', 'description');
    expect($titles())->toBe(['Beta', 'Alpha']);
    $page->call('sort', 'description');
    expect($titles())->toBe(['Alpha', 'Beta']);
})->with([
    'categories' => [CategoriesIndex::class, Category::class, 'categories'],
    'groups' => [GroupsIndex::class, Group::class, 'groups'],
    'places' => [PlacesIndex::class, Place::class, 'places'],
]);

test('items are sorted by the title of their category, place and group', function (string $component, ?string $retired): void {
    ($this->createItem)('Mixer', 'Audio', 'Shed', 'Board', ['date_of_retirement' => $retired]);
    ($this->createItem)('Beamer', 'Video', 'Attic', 'Club', ['date_of_retirement' => $retired]);
    ($this->createItem)('Cable', 'Cables', 'Basement', 'Arts', ['date_of_retirement' => $retired]);

    $titles = fn (string $column, string $direction = 'asc'): array => Livewire::test($component)
        ->set('sortBy', $column)
        ->set('sortDirection', $direction)
        ->viewData('items')->pluck('title')->all();

    expect($titles(''))->toBe(['Mixer', 'Beamer', 'Cable'])
        ->and($titles('title'))->toBe(['Beamer', 'Cable', 'Mixer'])
        ->and($titles('category'))->toBe(['Mixer', 'Cable', 'Beamer'])
        ->and($titles('place', 'desc'))->toBe(['Mixer', 'Cable', 'Beamer'])
        ->and($titles('group'))->toBe(['Cable', 'Mixer', 'Beamer']);
})->with([
    'items' => [ItemsIndex::class, null],
    'retired items' => [ItemsRetired::class, '2020-01-01'],
]);

test('technical inspections are due first unless sorted otherwise', function (): void {
    ($this->createItem)('Ladder', 'Tools', 'Shed', 'Board', ['next_technical_inspection' => '2027-03-01']);
    ($this->createItem)('Drill', 'Tools', 'Shed', 'Board', ['next_technical_inspection' => '2027-01-01']);

    $page = Livewire::test(TechnicalInspection::class);
    expect($page->viewData('items')->pluck('title')->all())->toBe(['Drill', 'Ladder']);

    $page->call('sort', 'title')->call('sort', 'title');
    expect($page->viewData('items')->pluck('title')->all())->toBe(['Ladder', 'Drill']);
});

test('sorting from the URL is limited to the listed columns', function (): void {
    Group::create(['title' => 'Beta', 'email' => 'b@example.org']);
    Group::create(['title' => 'Alpha', 'email' => 'a@example.org']);

    $page = Livewire::withQueryParams(['sortBy' => 'id; drop table groups', 'sortDirection' => 'sideways'])
        ->test(GroupsIndex::class);

    expect($page->viewData('groups')->pluck('title')->all())->toBe(['Alpha', 'Beta'])
        ->and($page->get('sortDirection'))->toBe('asc');
});

test('changing the sort goes back to the first page', function (): void {
    foreach (range(1, 11) as $number) {
        Group::create(['title' => 'Group '.$number, 'email' => $number.'@example.org']);
    }

    Livewire::test(GroupsIndex::class)
        ->call('nextPage')
        ->assertSet('paginators.page', 2)
        ->call('sort', 'email')
        ->assertSet('paginators.page', 1);
});

test('filtering technical inspections goes back to the first page', function (): void {
    foreach (range(1, 11) as $number) {
        ($this->createItem)('Ladder '.$number, 'Tools', 'Shed', 'Board', ['next_technical_inspection' => '2027-01-01']);
    }

    Livewire::test(TechnicalInspection::class)
        ->call('nextPage')
        ->assertSet('paginators.page', 2)
        ->set('title', 'Ladder 1')
        ->assertSet('paginators.page', 1);
});

test('the column headers sort the table', function (): void {
    Group::create(['title' => 'Board', 'email' => 'board@example.org']);

    $this->get(route('groups-index'))
        ->assertOk()
        ->assertSee("wire:click=\"sort('email')\"", false);
});
