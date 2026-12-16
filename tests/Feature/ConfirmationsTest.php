<?php

use App\Livewire\Inventory\Groups\GroupsEdit;
use App\Livewire\Inventory\Items\ItemAttachments;
use App\Livewire\Inventory\Items\ItemImages;
use App\Livewire\Inventory\Items\ItemsEdit;
use App\Livewire\Inventory\MassActions;
use App\Livewire\Lending\LendingsEditItems;
use App\Models\Category;
use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\InventoryAttachment;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake();

    $this->group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    $this->item = Item::create([
        'title' => 'Beamer',
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'group' => $this->group->id,
        'number' => 3,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->actingAs(User::factory()->withGroups(['admin'])->create());
});

test('an image is only deleted after confirmation', function (): void {
    InventoryImage::create(['item_id' => $this->item->id, 'filename' => 'picture']);

    $page = Livewire::test(ItemImages::class, ['id' => $this->item->id])
        ->call('prepareDeleteImage', 'picture')
        ->assertDispatched('modal-show', name: 'delete-image')
        ->assertSeeHtml('wire:click="'.e("deleteImage('picture')").'"');
    expect(InventoryImage::count())->toBe(1);

    $page->call('deleteImage', 'picture')->assertDispatched('modal-close', name: 'delete-image');
    expect(InventoryImage::count())->toBe(0);
});

test('an attachment is only deleted after confirmation', function (): void {
    InventoryAttachment::create(['item_id' => $this->item->id, 'title' => 'Manual', 'filename' => 'manual.pdf']);

    $page = Livewire::test(ItemAttachments::class, ['id' => $this->item->id])
        ->call('prepareDeleteAttachment', 'manual.pdf')
        ->assertDispatched('modal-show', name: 'delete-attachment')
        ->assertSee(__('inventory.deleteAttachmentDialogQuestion', ['attachment' => 'Manual']))
        ->assertSeeHtml('wire:click="'.e("deleteAttachment('manual.pdf')").'"');
    expect(InventoryAttachment::count())->toBe(1);

    $page->call('deleteAttachment', 'manual.pdf')->assertDispatched('modal-close', name: 'delete-attachment');
    expect(InventoryAttachment::count())->toBe(0);
});

test('setting the date of retirement of an item asks for confirmation', function (): void {
    $page = Livewire::test(ItemsEdit::class, ['id' => $this->item->id])
        ->set('dateOfRetirement', '2026-12-31')
        ->call('confirmSave')
        ->assertDispatched('modal-show', name: 'retire');
    expect($this->item->refresh()->date_of_retirement)->toBeNull();

    $page->call('save');
    expect($this->item->refresh()->date_of_retirement)->toBe('2026-12-31');

    // Already retired: nothing to ask
    $page->set('title', 'Projector')->call('confirmSave')->assertNotDispatched('modal-show');
    expect($this->item->refresh()->title)->toBe('Projector');
});

test('saving an item without retiring it does not ask', function (): void {
    Livewire::test(ItemsEdit::class, ['id' => $this->item->id])
        ->set('title', 'Projector')
        ->call('confirmSave')
        ->assertNotDispatched('modal-show');

    expect($this->item->refresh()->title)->toBe('Projector');
});

test('retiring several items asks for confirmation', function (): void {
    $page = Livewire::test(MassActions::class)
        ->set('items', [(string) $this->item->id])
        ->set('action', 'retirement')
        ->call('confirmSave')
        ->assertHasErrors(['retirement' => 'required'])
        ->assertNotDispatched('modal-show')
        ->set('retirement', '2026-12-31')
        ->call('confirmSave')
        ->assertHasNoErrors()
        ->assertDispatched('modal-show', name: 'retire');
    expect($this->item->refresh()->date_of_retirement)->toBeNull();

    $page->call('save')->assertRedirect('/inventory/items');
    expect($this->item->refresh()->date_of_retirement)->toBe('2026-12-31');
});

test('other mass actions do not ask', function (): void {
    Livewire::test(MassActions::class)
        ->set('items', [(string) $this->item->id])
        ->set('action', 'borrowability')
        ->set('borrowability', false)
        ->call('confirmSave')
        ->assertNotDispatched('modal-show')
        ->assertRedirect('/inventory/items');

    expect((bool) $this->item->refresh()->borrowable)->toBeFalse();
});

test('a role is only removed after confirmation', function (): void {
    $role = GroupRoles::create(['group' => $this->group->id, 'role' => 'tech']);

    $page = Livewire::test(GroupsEdit::class, ['id' => $this->group->id])
        ->call('prepareRemoveRole', $role->id)
        ->assertDispatched('modal-show', name: 'remove-role')
        ->assertSee(__('inventory.removeRoleDialogQuestion', ['role' => 'tech']));
    expect(GroupRoles::count())->toBe(1);

    $page->call('removeRole', $role->id)->assertDispatched('modal-close', name: 'remove-role');
    expect(GroupRoles::count())->toBe(0);
});

test('an item is only removed from a lending after confirmation', function (): void {
    $lending = LendingRequest::create([
        'user_id' => auth()->id(),
        'name' => 'Jane Doe',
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
    LendingItem::create(['lending' => $lending->id, 'item' => $this->item->id, 'number' => 1]);

    $page = Livewire::test(LendingsEditItems::class, ['id' => $lending->id])
        ->call('prepareRemoveItem', $this->item->id)
        ->assertDispatched('modal-show', name: 'remove-item')
        ->assertSee(__('lending.removeItemDialogQuestion', ['item' => 'Beamer']));
    expect(LendingItem::count())->toBe(1);

    $page->call('removeItem', $this->item->id)->assertDispatched('modal-close', name: 'remove-item');
    expect(LendingItem::count())->toBe(0);
});
