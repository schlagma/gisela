<?php

use App\Livewire\Inventory\Categories\CategoriesIndex;
use App\Livewire\Inventory\Groups\GroupsIndex;
use App\Livewire\Inventory\Groups\GroupsView;
use App\Livewire\Inventory\Places\PlacesIndex;
use App\Livewire\Inventory\Places\PlacesView;
use App\Models\Category;
use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\Item;
use App\Models\LendingRequest;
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

test('the list is searched by title and description', function (string $name, string $component): void {
    $titles = fn (string $search): array => Livewire::actingAs($this->user)
        ->test($component)
        ->set('search', $search)
        ->viewData($name)->pluck('title')->all();

    expect($titles(''))->toBe(['Unused', 'Used'])
        ->and($titles(' UNUS '))->toBe(['Unused'])
        ->and($titles('about used'))->toBe(['Used'])
        ->and($titles('missing'))->toBe([]);
})->with('index pages');

test('groups are searched by title, description and email address', function (string $search, array $titles): void {
    Group::create(['title' => 'Board', 'description' => 'Runs the 100 % club', 'email' => 'chair@example.org']);

    $groups = Livewire::actingAs($this->user)->test(GroupsIndex::class)->set('search', $search)->viewData('groups');

    expect($groups->pluck('title')->all())->toBe($titles);
})->with([
    'nothing' => ['', ['Board', 'Unused', 'Used']],
    'title' => [' BOARD ', ['Board']],
    'description' => ['about used', ['Used']],
    'email address' => ['chair@', ['Board']],
    'no match' => ['missing', []],
]);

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

test('a record that came into use after the confirmation is not deleted', function (string $name, string $component, string $model, string $column): void {
    $page = Livewire::actingAs($this->admin)->test($component)->call('checkUsage', ($this->id)($name, 'Unused'));
    Item::query()->update([$column => ($this->id)($name, 'Unused')]);

    $page->call('delete')
        ->assertDispatched('modal-close', name: 'delete')
        ->assertDispatched('modal-show', name: 'usage')
        ->assertSee('Projector');
    expect((int) $model::count())->toBe(2);
})->with([
    'categories' => ['categories', CategoriesIndex::class, Category::class, 'category'],
    'groups' => ['groups', GroupsIndex::class, Group::class, 'group'],
    'places' => ['places', PlacesIndex::class, Place::class, 'place'],
]);

test('groups and places are deleted from their page if unused', function (string $name, string $component, string $model): void {
    Livewire::actingAs($this->admin)
        ->test($component, ['id' => ($this->id)($name, 'Used')])
        ->call('checkUsage')
        ->assertDispatched('modal-show', name: 'usage')
        ->call('delete')
        ->assertNoRedirect();
    expect((int) $model::count())->toBe(2);

    Livewire::test($component, ['id' => ($this->id)($name, 'Unused')])
        ->call('checkUsage')
        ->assertDispatched('modal-show', name: 'delete')
        ->call('delete')
        ->assertRedirect('/inventory/'.$name);
    expect((array) $model::pluck('title')->all())->toBe(['Used']);
})->with([
    'groups' => ['groups', GroupsView::class, Group::class],
    'places' => ['places', PlacesView::class, Place::class],
]);

test('a group with lendings is not deleted', function (string $component): void {
    $id = ($this->id)('groups', 'Unused');
    LendingRequest::create([
        'user_id' => $this->user->id,
        'name' => 'Applicant',
        'email' => 'applicant@example.org',
        'address' => 'Street 1',
        'project_name' => 'Summer party',
        'project_description' => 'Description',
        'project_begin' => '2026-12-01',
        'project_end' => '2026-12-02',
        'pickup' => '2026-12-01 10:00',
        'return' => '2026-12-02 10:00',
        'terms_accepted' => true,
        'group_id' => $id,
        'status' => '5',
    ]);

    $page = Livewire::actingAs($this->admin)->test($component, $component === GroupsView::class ? ['id' => $id] : []);
    $page->call('checkUsage', ...($component === GroupsView::class ? [] : [$id]))
        ->assertDispatched('modal-show', name: 'usage')
        ->assertSee('Summer party')
        ->call('delete');

    expect(Group::count())->toBe(2);
})->with([GroupsIndex::class, GroupsView::class]);

test('the roles of a group are deleted with it', function (): void {
    foreach (['Used', 'Unused'] as $title) {
        GroupRoles::create(['group' => ($this->id)('groups', $title), 'role' => strtolower($title)]);
    }

    Livewire::actingAs($this->admin)->test(GroupsView::class, ['id' => ($this->id)('groups', 'Unused')])->call('delete');

    expect(GroupRoles::pluck('role')->all())->toBe(['used']);
});

test('users without permission cannot delete records', function (string $name, string $component, string $model): void {
    Livewire::actingAs($this->user)
        ->test($component)
        ->call('checkUsage', ($this->id)($name, 'Unused'))
        ->assertForbidden();
    Livewire::test($component)->call('delete')->assertForbidden();

    expect((int) $model::count())->toBe(2);
})->with('index pages');
