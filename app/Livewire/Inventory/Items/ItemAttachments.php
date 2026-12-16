<?php

namespace App\Livewire\Inventory\Items;

use App\Models\InventoryAttachment;
use App\Models\Item;
use App\Models\ItemEditHistory;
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
        $this->authorize('update', Item::findOrFail($this->id));

        $this->validateOnly('attachmentsInput.*');

        foreach ($this->attachmentsInput as $file) {
            $filename = Str::uuid().'.pdf';
            $file->storeAs('attachments', $filename);
            InventoryAttachment::create([
                'item_id' => $this->id,
                'title' => $file->getClientOriginalName(),
                'filename' => $filename,
            ]);
        }

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'add_attachment',
            'date' => now(),
        ]);

        $this->attachmentsInput = [];
        $this->loadAttachments();
        $this->dispatch('item-files-changed');

        Flux::toast(variant: 'success', text: trans('inventory.attachmentsAdded'));
    }

    public function updateAttachmentTitle(int $key): void
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $attachment = $this->attachments?->get($key);
        if ($attachment === null) {
            abort(404);
        }

        // The list comes from the browser: only update an existing attachment of this item
        InventoryAttachment::where('item_id', $this->id)
            ->findOrFail((int) $attachment->id)
            ->update(['title' => $attachment->title]);
        $this->dispatch('item-files-changed');

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'update_attachment',
            'date' => now(),
        ]);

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
        $this->authorize('update', Item::findOrFail($this->id));

        $attachment = $this->attachment($filename);
        $deletedStorage = Storage::delete('attachments/'.$attachment->filename);
        $deletedDB = $attachment->delete();
        $this->loadAttachments();
        $this->dispatch('item-files-changed');

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'remove_attachment',
            'date' => now(),
        ]);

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
