<?php

use App\Livewire\Inventory\Items\ItemsIndex;
use App\Livewire\Inventory\Items\ItemsView;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $category = Category::create(['title' => 'Category']);
    $place = Place::create(['title' => 'Place']);
    $group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    $this->createItem = fn (string $title, bool $borrowable = true): Item => Item::create([
        'title' => $title,
        'category' => $category->id,
        'place' => $place->id,
        'group' => $group->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => $borrowable,
        'image' => '[]',
    ]);
    $this->item = ($this->createItem)('Projector');

    $this->user = User::factory()->create();
    $this->admin = User::factory()->withGroups(['admin'])->create(['name' => 'Ada Admin']);
});

test('items are added to the cart from the list once', function (): void {
    $second = ($this->createItem)('Mixer');

    $page = Livewire::actingAs($this->user)
        ->test(ItemsIndex::class)
        ->call('addToCart', $this->item->id)
        ->assertDispatched('cart-updated')
        ->call('addToCart', $second->id)
        ->assertDispatched('cart-updated');

    $cart = [['id' => $this->item->id, 'number' => 1], ['id' => $second->id, 'number' => 1]];
    expect(session('cart'))->toBe($cart);

    $page->call('addToCart', $this->item->id)->assertNotDispatched('cart-updated');
    expect(session('cart'))->toBe($cart);
});

test('only existing borrowable items are added to the cart from the list', function (): void {
    $fixed = ($this->createItem)('Shelf', false);

    Livewire::actingAs($this->user)
        ->test(ItemsIndex::class)
        ->call('addToCart', $fixed->id)
        ->call('addToCart', 999)
        ->assertNotDispatched('cart-updated');

    expect(session('cart'))->toBeNull();
});

test('an item is added to the cart from its page once', function (): void {
    session()->put('cart', [['id' => 999, 'number' => 2]]);

    Livewire::actingAs($this->user)
        ->test(ItemsView::class, ['id' => $this->item->id])
        ->call('addToCart')
        ->assertDispatched('cart-updated')
        ->call('addToCart')
        ->assertNotDispatched('cart-updated');

    expect(session('cart'))->toBe([['id' => 999, 'number' => 2], ['id' => $this->item->id, 'number' => 1]]);
});

test('an item is retired from the list after confirmation', function (): void {
    $other = ($this->createItem)('Mixer');

    $page = Livewire::actingAs($this->admin)
        ->test(ItemsIndex::class)
        ->call('prepareRetireItem', $this->item->id)
        ->assertDispatched('modal-show', name: 'retire')
        ->assertSee(__('inventory.retireItemDialogQuestion', ['item' => 'Projector']));
    expect($this->item->refresh()->date_of_retirement)->toBeNull();

    $page->call('retireItem')->assertDispatched('modal-close', name: 'retire');
    expect($this->item->refresh()->date_of_retirement)->toBe(date('Y-m-d'))
        ->and($other->refresh()->date_of_retirement)->toBeNull()
        ->and($page->viewData('items')->pluck('title')->all())->toBe(['Mixer'])
        ->and(ActivityLog::sole()->only(['subject_type', 'subject_id', 'action', 'actor_name', 'subject_label']))
        ->toBe(['subject_type' => 'item', 'subject_id' => (string) $this->item->id, 'action' => 'item.retired', 'actor_name' => 'Ada Admin', 'subject_label' => 'Projector']);
});

test('an item is retired from its page', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ItemsView::class, ['id' => $this->item->id])
        ->call('retireItem')
        ->assertDispatched('modal-close', name: 'retire-item');

    expect($this->item->refresh()->date_of_retirement)->toBe(date('Y-m-d'))
        ->and(ActivityLog::sole()->action)->toBe('item.retired');
});

test('users without permission cannot retire items', function (): void {
    Livewire::actingAs($this->user)
        ->test(ItemsIndex::class)
        ->call('prepareRetireItem', $this->item->id)
        ->assertForbidden();
    Livewire::test(ItemsView::class, ['id' => $this->item->id])->call('retireItem')->assertForbidden();

    expect($this->item->refresh()->date_of_retirement)->toBeNull();
});
