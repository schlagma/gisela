<?php

use App\Livewire\Inventory\Items\ItemAttachments;
use App\Models\Category;
use App\Models\Group;
use App\Models\InventoryAttachment;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake();

    $item = Item::create([
        'title' => 'Beamer',
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'group' => Group::create(['title' => 'Group', 'email' => 'group@example.org'])->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->page = Livewire::actingAs(User::factory()->withGroups(['admin'])->create())->test(ItemAttachments::class, ['id' => $item->id]);
    $this->pdf = fn (string $name): UploadedFile => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF");
    $this->text = UploadedFile::fake()->createWithContent('notes.txt', 'Text');
});

test('several attachments can be uploaded at once', function (): void {
    $this->page
        ->set('attachmentsInput', [($this->pdf)('manual.pdf'), ($this->pdf)('invoice.pdf')])
        ->assertSee(['manual.pdf', 'invoice.pdf'])
        ->call('uploadAttachments')
        ->assertHasNoErrors()
        ->assertSet('attachmentsInput', []);

    expect(InventoryAttachment::pluck('title')->all())->toBe(['manual.pdf', 'invoice.pdf'])
        ->and(Storage::files('attachments'))->toHaveCount(2);
});

test('only PDF files are stored', function (): void {
    $this->page
        ->set('attachmentsInput', [$this->text, ($this->pdf)('manual.pdf')])
        ->assertHasErrors('attachmentsInput.0')
        ->call('uploadAttachments')
        ->assertHasErrors('attachmentsInput.0')
        ->assertSee(__('validation.mimetypes', ['values' => 'application/pdf']));
    expect(InventoryAttachment::count())->toBe(0);

    $this->page->call('removeAttachmentFromInput', 0)->assertHasNoErrors()->call('uploadAttachments')->assertHasNoErrors();
    expect(InventoryAttachment::pluck('title')->all())->toBe(['manual.pdf']);
});
