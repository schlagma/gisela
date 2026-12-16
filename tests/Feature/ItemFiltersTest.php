<?php

use App\Livewire\Inventory\Items\ItemsIndex;
use App\Livewire\Inventory\Items\ItemsRetired;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
    $this->categories = collect(['Audio', 'Video'])->map(fn (string $title) => Category::create(['title' => $title])->id);
    $place = Place::create(['title' => 'Place']);
    $group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    $this->createItem = fn (array $attributes): Item => Item::create($attributes + [
        'category' => $this->categories[0],
        'place' => $place->id,
        'group' => $group->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
});

test('the search covers title, description and condition', function (string $component, ?string $retired): void {
    ($this->createItem)(['title' => 'Mixer', 'date_of_retirement' => $retired]);
    ($this->createItem)(['title' => 'Cable', 'description' => '<p>For the mixer</p>', 'date_of_retirement' => $retired]);
    ($this->createItem)(['title' => 'Case', 'condition' => '<p>Mixer &amp; lid scratched</p>', 'date_of_retirement' => $retired]);
    ($this->createItem)(['title' => 'Projector', 'category' => $this->categories[1], 'date_of_retirement' => $retired]);

    $titles = fn (string $search, array $category = []): array => Livewire::test($component)
        ->set('search', $search)
        ->set('category', $category)
        ->viewData('items')->pluck('title')->all();

    expect($titles('mixer'))->toBe(['Mixer', 'Cable', 'Case'])
        ->and($titles('Mixer & lid'))->toBe(['Case'])
        ->and($titles('mixer', [$this->categories[1]]))->toBe([])
        ->and($titles('', [$this->categories[1]]))->toBe(['Projector']);
})->with([
    'items' => [ItemsIndex::class, null],
    'retired items' => [ItemsRetired::class, '2020-01-01'],
]);

test('the list can be limited to borrowable items', function (string $borrowable, array $titles): void {
    ($this->createItem)(['title' => 'Mixer']);
    ($this->createItem)(['title' => 'Cabinet', 'borrowable' => false]);

    expect(Livewire::test(ItemsIndex::class)->set('borrowable', $borrowable)->viewData('items')->pluck('title')->all())->toBe($titles);
})->with([
    ['', ['Mixer', 'Cabinet']],
    ['yes', ['Mixer']],
    ['no', ['Cabinet']],
]);
