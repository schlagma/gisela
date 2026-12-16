<?php

use App\Livewire\Inventory\Categories\CategoriesIndex;
use App\Livewire\Inventory\Groups\GroupsIndex;
use App\Livewire\Inventory\Places\PlacesIndex;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    /** @var array<string, array<string, int>> $records */
    $records = [];
    foreach (['categories' => Category::class, 'groups' => Group::class, 'places' => Place::class] as $name => $model) {
        foreach (['Used', 'Unused'] as $title) {
            $records[$name][$title] = $model::create([
                'title' => $title,
                'description' => 'About '.$title,
                'email' => strtolower($title).'@example.org',
            ])->id;
        }
    }
    $this->id = fn (string $name, string $title): int => $records[$name][$title];
    Item::create([
        'title' => 'Projector',
        'category' => $records['categories']['Used'],
        'place' => $records['places']['Used'],
        'group' => $records['groups']['Used'],
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);

    $this->user = User::factory()->create();
    $this->admin = User::factory()->withGroups(['admin'])->create();
});

dataset('index pages', [
    'categories' => ['categories', CategoriesIndex::class, Category::class],
    'groups' => ['groups', GroupsIndex::class, Group::class],
    'places' => ['places', PlacesIndex::class, Place::class],
]);

test('the page lists all records', function (string $name): void {
    foreach ([$this->user, $this->admin] as $user) {
        $this->actingAs($user)->get(route($name.'-index'))->assertOk()->assertSeeInOrder(['Unused', 'Used']);
    }
})->with('index pages');

test('the list can be filtered', function (string $name, string $component): void {
    $titles = fn (string $filter, string $value): array => Livewire::actingAs($this->user)
        ->test($component)
        ->set($filter, $value)
        ->viewData($name)->pluck('title')->all();

    expect($titles('title', 'unus'))->toBe(['Unused'])
        ->and($titles('description', 'about used'))->toBe(['Used'])
        ->and($titles('title', 'missing'))->toBe([]);
})->with('index pages');

test('groups can be filtered by email address', function (): void {
    $groups = Livewire::actingAs($this->user)->test(GroupsIndex::class)->set('email', 'unused@')->viewData('groups');

    expect($groups->pluck('title')->all())->toBe(['Unused']);
});

test('only unused records can be deleted', function (string $name, string $component, string $model): void {
    Livewire::actingAs($this->admin)
        ->test($component)
        ->call('checkUsage', ($this->id)($name, 'Used'))
        ->assertDispatched('modal-show', name: 'usage')
        ->assertNotDispatched('modal-show', name: 'delete')
        ->assertSee('Projector');

    $page = Livewire::test($component)
        ->call('checkUsage', ($this->id)($name, 'Unused'))
        ->assertDispatched('modal-show', name: 'delete');
    expect((int) $model::count())->toBe(2);

    $page->call('delete')->assertDispatched('modal-close', name: 'delete');
    expect((array) $model::pluck('title')->all())->toBe(['Used']);
})->with('index pages');

test('users without permission cannot delete records', function (string $name, string $component, string $model): void {
    Livewire::actingAs($this->user)
        ->test($component)
        ->call('checkUsage', ($this->id)($name, 'Unused'))
        ->assertForbidden();
    Livewire::test($component)->call('delete')->assertForbidden();

    expect((int) $model::count())->toBe(2);
})->with('index pages');
