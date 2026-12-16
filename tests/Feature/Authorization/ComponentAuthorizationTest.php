<?php

use App\Livewire\Inventory\Categories\CategoriesAdd;
use App\Livewire\Inventory\Categories\CategoriesEdit;
use App\Livewire\Inventory\Export;
use App\Livewire\Inventory\Groups\GroupsAdd;
use App\Livewire\Inventory\Groups\GroupsEdit;
use App\Livewire\Inventory\Items\ItemAttachments;
use App\Livewire\Inventory\Items\ItemImages;
use App\Livewire\Inventory\Items\ItemsAdd;
use App\Livewire\Inventory\Items\ItemsEdit;
use App\Livewire\Inventory\MassActions;
use App\Livewire\Inventory\Places\PlacesAdd;
use App\Livewire\Inventory\Places\PlacesEdit;
use App\Livewire\Inventory\TechnicalInspection;
use App\Livewire\Legal\Edit as LegalEdit;
use App\Livewire\Lending\AllApplications;
use App\Livewire\Lending\LendingsPast;
use App\Livewire\Stocktaking\StocktakingIndex;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $category = Category::create(['title' => 'Category']);
    $place = Place::create(['title' => 'Place']);
    $group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);

    $this->ids = [
        'category' => $category->id,
        'place' => $place->id,
        'group' => $group->id,
        'item' => Item::create([
            'title' => 'Item',
            'category' => $category->id,
            'place' => $place->id,
            'group' => $group->id,
            'number' => 1,
            'project' => '[]',
            'receipt' => '[]',
            'borrowable' => true,
            'image' => '[]',
        ])->id,
    ];
});

dataset('protected components', [
    'add item' => [ItemsAdd::class, null],
    'edit item' => [ItemsEdit::class, 'item'],
    'item images' => [ItemImages::class, 'item'],
    'item attachments' => [ItemAttachments::class, 'item'],
    'add group' => [GroupsAdd::class, null],
    'edit group' => [GroupsEdit::class, 'group'],
    'add place' => [PlacesAdd::class, null],
    'edit place' => [PlacesEdit::class, 'place'],
    'add category' => [CategoriesAdd::class, null],
    'edit category' => [CategoriesEdit::class, 'category'],
    'mass actions' => [MassActions::class, null],
    'technical inspection' => [TechnicalInspection::class, null],
    'export' => [Export::class, null],
    'stocktaking' => [StocktakingIndex::class, null],
    'edit legal texts' => [LegalEdit::class, null],
    'current lending requests' => [AllApplications::class, null],
    'past lending requests' => [LendingsPast::class, null],
]);

test('users without permission are rejected', function (string $component, ?string $record): void {
    $this->withoutExceptionHandling();

    $params = $record ? ['id' => $this->ids[$record]] : [];

    expect(fn () => Livewire::actingAs(User::factory()->create())->test($component, $params))
        ->toThrow(AuthorizationException::class);
})->with('protected components');

test('admins are allowed', function (string $component, ?string $record): void {
    $params = $record ? ['id' => $this->ids[$record]] : [];

    Livewire::actingAs(User::factory()->withGroups(['admin'])->create())
        ->test($component, $params)
        ->assertOk();
})->with('protected components');

dataset('protected actions', [
    // component, record, action, table that must stay unchanged, valid input
    'save new item' => [ItemsAdd::class, null, 'save', 'items', ['title' => 'New item', 'group' => 'group', 'category' => 'category', 'place' => 'place']],
    'save item' => [ItemsEdit::class, 'item', 'save', 'items', []],
    'save new group' => [GroupsAdd::class, null, 'save', 'groups', ['title' => 'New group', 'email' => 'new@example.org']],
    'save group' => [GroupsEdit::class, 'group', 'save', 'groups', []],
    'add group role' => [GroupsEdit::class, 'group', 'addRole', 'group_roles', ['newRole' => 'new-role']],
    'save new place' => [PlacesAdd::class, null, 'save', 'places', ['title' => 'New place']],
    'save place' => [PlacesEdit::class, 'place', 'save', 'places', []],
    'save new category' => [CategoriesAdd::class, null, 'save', 'categories', ['title' => 'New category']],
    'save category' => [CategoriesEdit::class, 'category', 'save', 'categories', []],
]);

test('actions are rejected when the permission was lost after loading the page', function (string $component, ?string $record, string $action, string $table, array $input): void {
    $user = User::factory()->withGroups(['hv'])->create();
    $params = $record ? ['id' => $this->ids[$record]] : [];

    $page = Livewire::actingAs($user)->test($component, $params);
    $page->assertOk();
    foreach ($input as $property => $value) {
        $page->set($property, $this->ids[$value] ?? $value);
    }

    // The user loses the budget officer group while the page is open
    $user->update(['groups' => json_encode([])]);
    $before = DB::table($table)->get()->toJson();
    $this->travel(1)->minutes();

    $page->call($action)->assertForbidden();

    expect(DB::table($table)->get()->toJson())->toBe($before);
})->with('protected actions');
