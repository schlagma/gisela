<?php

use App\Livewire\Inventory\Items\ItemAttachments;
use App\Livewire\Inventory\Items\ItemImages;
use App\Livewire\Inventory\Items\ItemsView;
use App\Models\Category;
use App\Models\Group;
use App\Models\InventoryAttachment;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake();

    $category = Category::create(['title' => 'Category']);
    $place = Place::create(['title' => 'Place']);
    $group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    $createItem = fn (string $title): Item => Item::create([
        'title' => $title,
        'category' => $category->id,
        'place' => $place->id,
        'group' => $group->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);

    $this->item = $createItem('Mine');
    $this->otherItem = $createItem('Other');

    foreach (['mine' => $this->item, 'other' => $this->otherItem] as $name => $item) {
        InventoryAttachment::create(['item_id' => $item->id, 'title' => $name, 'filename' => "{$name}.pdf"]);
        Storage::put("attachments/{$name}.pdf", 'pdf');
        InventoryImage::create(['item_id' => $item->id, 'filename' => $name]);
        Storage::put("item-images/{$name}_200.avif", 'avif');
    }
    Storage::put('secret.txt', 'secret');

    $this->editor = User::factory()->withGroups(['hv'])->create();
});

test('attachments of the item can be downloaded', function (): void {
    Livewire::actingAs(User::factory()->create())
        ->test(ItemsView::class, ['id' => $this->item->id])
        ->call('downloadAttachment', 'mine.pdf')
        ->assertFileDownloaded('mine.pdf');
});

test('attachments of other items or other files cannot be downloaded', function (string $filename, string $component): void {
    $page = Livewire::actingAs($this->editor)->test($component, ['id' => $this->item->id]);

    $page->call('downloadAttachment', $filename)->assertNotFound();
})->with(['other.pdf', '../secret.txt'])->with([ItemsView::class, ItemAttachments::class]);

test('attachments of other items cannot be deleted', function (): void {
    $page = Livewire::actingAs($this->editor)->test(ItemAttachments::class, ['id' => $this->item->id]);

    $page->call('deleteAttachment', 'other.pdf')->assertNotFound();

    expect(InventoryAttachment::where('filename', 'other.pdf')->exists())->toBeTrue();
    Storage::assertExists('attachments/other.pdf');
});

test('attachments of the item can be deleted', function (): void {
    Livewire::actingAs($this->editor)
        ->test(ItemAttachments::class, ['id' => $this->item->id])
        ->call('deleteAttachment', 'mine.pdf')
        ->assertOk();

    expect(InventoryAttachment::where('filename', 'mine.pdf')->exists())->toBeFalse();
    Storage::assertMissing('attachments/mine.pdf');
});

test('images of other items cannot be deleted', function (): void {
    $page = Livewire::actingAs($this->editor)->test(ItemImages::class, ['id' => $this->item->id]);

    $page->call('deleteImage', 'other')->assertNotFound();

    expect(InventoryImage::where('filename', 'other')->exists())->toBeTrue();
    Storage::assertExists('item-images/other_200.avif');
});

test('images of the item can be deleted', function (): void {
    Livewire::actingAs($this->editor)
        ->test(ItemImages::class, ['id' => $this->item->id])
        ->call('deleteImage', 'mine')
        ->assertOk();

    expect(InventoryImage::where('filename', 'mine')->exists())->toBeFalse();
    Storage::assertMissing('item-images/mine_200.avif');
});

test('attachments of other items cannot be renamed', function (): void {
    $otherAttachment = InventoryAttachment::where('filename', 'other.pdf')->sole();

    $page = Livewire::actingAs($this->editor)->test(ItemAttachments::class, ['id' => $this->item->id]);

    // Like the browser: send the changed list together with the call
    $page->update(
        calls: [['method' => 'updateAttachmentTitle', 'params' => [0], 'path' => '']],
        updates: ['attachments.0.id' => $otherAttachment->id, 'attachments.0.title' => 'Renamed'],
    )->assertNotFound();

    expect($otherAttachment->refresh()->title)->toBe('other');
});

test('attachments of the item can be renamed', function (): void {
    Livewire::actingAs($this->editor)
        ->test(ItemAttachments::class, ['id' => $this->item->id])
        ->update(
            calls: [['method' => 'updateAttachmentTitle', 'params' => [0], 'path' => '']],
            updates: ['attachments.0.title' => 'Renamed'],
        )
        ->assertOk();

    expect(InventoryAttachment::where('filename', 'mine.pdf')->sole()->title)->toBe('Renamed');
});
