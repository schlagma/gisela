<?php

use App\Livewire\Inventory\Categories\CategoriesEdit;
use App\Livewire\Inventory\Export;
use App\Livewire\Inventory\Groups\GroupsEdit;
use App\Livewire\Inventory\Items\ItemsAdd;
use App\Livewire\Inventory\Items\ItemsEdit;
use App\Livewire\Inventory\Places\PlacesEdit;
use App\Livewire\Lending\LendingsEditItems;
use App\Livewire\Lending\LendingsView;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->category = Category::create(['title' => 'Category']);
    $this->place = Place::create(['title' => 'Place']);
    $this->group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    $this->createItem = fn (string $title, int $number = 1): Item => Item::create([
        'title' => $title,
        'category' => $this->category->id,
        'place' => $this->place->id,
        'group' => $this->group->id,
        'number' => $number,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->item = ($this->createItem)('Beamer', 3);
    $this->admin = User::factory()->withGroups(['admin'])->create();
    $this->lending = LendingRequest::create([
        'user_id' => $this->admin->id,
        'name' => $this->admin->name,
        'email' => 'applicant@example.org',
        'address' => 'Street 1',
        'project_name' => 'Project',
        'project_description' => 'Description',
        'project_begin' => '2026-12-01',
        'project_end' => '2026-12-02',
        'pickup' => '2026-12-01 10:00',
        'return' => '2026-12-02 10:00',
        'terms_accepted' => true,
        'group_id' => $this->group->id,
        'status' => '1',
    ]);
    LendingItem::create(['lending' => $this->lending->id, 'item' => $this->item->id, 'number' => 1]);
});

dataset('edit forms', [
    'item' => [ItemsEdit::class, 'item'],
    'category' => [CategoriesEdit::class, 'category'],
    'group' => [GroupsEdit::class, 'group'],
    'place' => [PlacesEdit::class, 'place'],
]);

test('unsaved input survives a re-render', function (string $component, string $record): void {
    Livewire::actingAs($this->admin)
        ->test($component, ['id' => $this->{$record}->id])
        ->set('title', 'Changed')
        ->call('$refresh')
        ->assertSet('title', 'Changed');
})->with('edit forms');

test('unsaved group input survives adding a role', function (): void {
    Livewire::actingAs($this->admin)
        ->test(GroupsEdit::class, ['id' => $this->group->id])
        ->set('title', 'Changed')
        ->set('newRole', 'new-role')
        ->call('addRole')
        ->assertSet('title', 'Changed');
});

test('the language of the mails to a group can be chosen', function (): void {
    $page = Livewire::actingAs($this->admin)
        ->test(GroupsEdit::class, ['id' => $this->group->id])
        ->assertSet('locale', '')
        ->set('locale', 'en')
        ->call('save')
        ->assertHasNoErrors();
    expect($this->group->refresh()->locale)->toBe('en');

    $page->set('locale', 'fr')->call('save')->assertHasErrors('locale');

    $page->set('locale', '')->call('save')->assertHasNoErrors();
    expect($this->group->refresh()->locale)->toBeNull();
});

test('the rejection reason and deposit survive a re-render', function (): void {
    Livewire::actingAs($this->admin)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('rejectReason', 'Draft')
        ->set('deposit', '25')
        ->call('$refresh')
        ->assertSet('rejectReason', 'Draft')
        ->assertSet('deposit', '25');
});

test('the export date filters survive a re-render', function (): void {
    Livewire::actingAs($this->admin)
        ->test(Export::class)
        ->set('dateOfReceipt', '2020-01-01')
        ->call('$refresh')
        ->assertSet('dateOfReceipt', '2020-01-01');
});

test('lending item numbers are validated against the stock', function (mixed $number, string $rule): void {
    Livewire::actingAs($this->admin)
        ->test(LendingsEditItems::class, ['id' => $this->lending->id])
        ->update(
            calls: [['method' => 'save', 'params' => [], 'path' => '']],
            updates: ['items.0.number' => $number],
        )
        ->assertHasErrors(['items.0.number' => $rule]);

    expect(LendingItem::sole()->number)->toBe(1);
})->with([
    'zero' => [0, 'min'],
    'negative' => [-1, 'min'],
    'more than in stock' => [4, 'max'],
    'empty' => ['', 'required'],
    'not a number' => ['abc', 'integer'],
]);

test('valid lending item numbers are saved', function (): void {
    Livewire::actingAs($this->admin)
        ->test(LendingsEditItems::class, ['id' => $this->lending->id])
        ->update(
            calls: [['method' => 'save', 'params' => [], 'path' => '']],
            updates: ['items.0.number' => 3],
        )
        ->assertHasNoErrors();

    expect(LendingItem::sole()->number)->toBe(3);
});

test('unsaved lending item numbers survive adding an item', function (): void {
    $other = ($this->createItem)('Speaker');

    Livewire::actingAs($this->admin)
        ->test(LendingsEditItems::class, ['id' => $this->lending->id])
        ->update(
            calls: [['method' => 'addItems', 'params' => [], 'path' => '']],
            updates: ['items.0.number' => 2, 'selectedItems' => [(string) $other->id]],
        )
        ->assertSet('items.0.number', 2);

    expect(LendingItem::count())->toBe(2);
});

test('adding an item twice does not duplicate it', function (): void {
    LendingItem::where('item', $this->item->id)->update(['number' => 2]);

    Livewire::actingAs($this->admin)
        ->test(LendingsEditItems::class, ['id' => $this->lending->id])
        ->set('selectedItems', [(string) $this->item->id])
        ->call('addItems');

    expect(LendingItem::where('item', $this->item->id)->count())->toBe(1);
});

test('a new item requires an existing group, category and place', function (string $field): void {
    $values = ['title' => 'New', 'group' => $this->group->id, 'category' => $this->category->id, 'place' => $this->place->id];

    $page = Livewire::actingAs($this->admin)->test(ItemsAdd::class);
    foreach ($values as $property => $value) {
        $page->set($property, $value);
    }

    $page->set($field, '')->call('save')->assertHasErrors($field);
    $page->set($field, 999)->call('save')->assertHasErrors($field);

    expect(Item::count())->toBe(1);
})->with(['group', 'category', 'place']);

test('a new item is saved with empty optional fields as null', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ItemsAdd::class)
        ->set('title', 'New')
        ->set('group', $this->group->id)
        ->set('category', $this->category->id)
        ->set('place', $this->place->id)
        ->set('dateOfReceipt', '')
        ->set('partOf', '')
        ->set('acquisitionCost', '')
        ->call('save')
        ->assertHasNoErrors();

    $item = Item::where('title', 'New')->sole();
    expect($item->date_of_receipt)->toBeNull()
        ->and($item->parent_item)->toBeNull()
        ->and($item->acquisition_cost)->toBeNull()
        ->and($item->image)->toBe('[]');
});
