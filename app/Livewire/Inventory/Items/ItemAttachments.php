<?php

namespace App\Livewire\Inventory\Items;

use App\Models\InventoryAttachment;
use App\Models\Item;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemAttachments extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $id;

    #[Locked]
    public bool $iconOnly = false;

    /** @var Collection<int, \stdClass>|null */
    public $attachments;

    /** @var array<int, TemporaryUploadedFile> */
    #[Validate(['attachmentsInput.*' => 'mimetypes:application/pdf'])]
    public $attachmentsInput = [];

    #[Locked]
    public ?string $attachmentToDelete = null;

    #[Locked]
    public ?string $attachmentToDeleteTitle = null;

    public function mount(int $id): void
    {
        $this->id = $id;

        $this->authorize('update', Item::findOrFail($id));
        $this->loadAttachments();
    }

    public function render(): View
    {
        return view('livewire.inventory.items.item-attachments');
    }

    /**
     * Load the attachments of the item, e.g. after uploading or deleting one.
     */
    private function loadAttachments(): void
    {
        $this->attachments = DB::table('inventory_attachments')->select('id', 'title', 'filename')->where('item_id', $this->id)->get();
    }

    public function updatedAttachmentsInput(): void
    {
        $this->validateOnly('attachmentsInput.*');
    }

    public function removeAttachmentFromInput(int $index): void
    {
        $attachment = $this->attachmentsInput[$index];
        $attachment->delete();
        unset($this->attachmentsInput[$index]);
        $this->attachmentsInput = array_values($this->attachmentsInput);

        $this->resetValidation();
        $this->validateOnly('attachmentsInput.*');
    }

    public function uploadAttachments(): void
    {
        $item = Item::findOrFail($this->id);
        $this->authorize('update', $item);

        $this->validateOnly('attachmentsInput.*');

        foreach ($this->attachmentsInput as $file) {
            $filename = Str::uuid().'.pdf';
            $file->storeAs('attachments', $filename);
            InventoryAttachment::create([
                'item_id' => $this->id,
                'title' => $file->getClientOriginalName(),
                'filename' => $filename,
            ]);
            $item->recordAction('attachment_added', ['attachment' => $file->getClientOriginalName()]);
        }

        $this->attachmentsInput = [];
        $this->loadAttachments();
        $this->dispatch('item-files-changed');

        Flux::toast(variant: 'success', text: trans('inventory.attachmentsAdded'));
    }

    public function updateAttachmentTitle(int $key): void
    {
        $item = Item::findOrFail($this->id);
        $this->authorize('update', $item);

        $attachment = $this->attachments?->get($key);
        if ($attachment === null) {
            abort(404);
        }

        // The list comes from the browser: only update an existing attachment of this item
        $record = InventoryAttachment::where('item_id', $this->id)->findOrFail((int) $attachment->id);
        $oldTitle = $record->title;
        $record->update(['title' => $attachment->title]);
        $this->dispatch('item-files-changed');

        if ($oldTitle !== $record->title) {
            $item->recordAction('attachment_updated', ['attachment' => ['old' => $oldTitle, 'new' => $record->title]]);
        }

        Flux::toast(variant: 'success', text: trans('inventory.attachmentTitleUpdated'));
    }

    public function downloadAttachment(string $filename): StreamedResponse
    {
        return Storage::download('attachments/'.$this->attachment($filename)->filename);
    }

    public function prepareDeleteAttachment(string $filename): void
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $attachment = $this->attachment($filename);
        $this->attachmentToDelete = $attachment->filename;
        $this->attachmentToDeleteTitle = $attachment->title;
        $this->modal('delete-attachment')->show();
    }

    public function deleteAttachment(string $filename): void
    {
        $item = Item::findOrFail($this->id);
        $this->authorize('update', $item);

        $attachment = $this->attachment($filename);
        $deletedStorage = Storage::delete('attachments/'.$attachment->filename);
        $deletedDB = $attachment->delete();
        $this->loadAttachments();
        $this->dispatch('item-files-changed');

        if ($deletedDB) {
            $item->recordAction('attachment_removed', ['attachment' => $attachment->title]);
        }

        if ($deletedDB && $deletedStorage) {
            Flux::toast(variant: 'success', text: trans('inventory.attachmentDeleted'));
        } else {
            Flux::toast(variant: 'danger', text: trans('inventory.attachmentDeletionFailed'));
        }
        $this->modal('delete-attachment')->close();
    }

    /**
     * The attachment of this item with the given filename.
     */
    private function attachment(string $filename): InventoryAttachment
    {
        return InventoryAttachment::where('item_id', $this->id)->where('filename', $filename)->firstOrFail();
    }
}
