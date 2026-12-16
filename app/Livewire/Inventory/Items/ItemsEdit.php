<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Category;
use App\Models\Group;
use App\Models\InventoryAttachment;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemsEdit extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $id;

    /** @var string|null */
    #[Validate('required')]
    public $title = '';

    /** @var string|null */
    public $description = '';

    /** @var string|null */
    public $condition = '';

    /** @var int|string|null */
    #[Validate('required|integer|exists:groups,id')]
    public $group = 1;

    /** @var int|string|null */
    #[Validate('required|integer|exists:categories,id')]
    public $category = 1;

    /** @var int|string|null */
    #[Validate('required|integer|exists:places,id')]
    public $place = 1;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfReceipt = '';

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfRetirement = '';

    /** @var int|string|null */
    #[Validate('required|integer|min:1')]
    public $number = 1;

    /** @var int|string|null */
    #[Validate('nullable|integer|exists:items,id')]
    public $partOf = '';

    /** @var string|null */
    public $supplier = '';

    /** @var string|null */
    #[Validate('nullable|date')]
    public $guaranteeUntil = '';

    /** @var float|string|null */
    #[Validate('nullable|numeric|min:0')]
    public $acquisitionCost = 0.0;

    /** @var string|null */
    public $project = '';

    /** @var string|null */
    public $receipt = '';

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfAccounting = '';

    /** @var bool|string|null */
    public $borrowable = false;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $nextInspection = '';

    /** @var array<int, array{url: string, filename: string}> */
    public array $pictures = [];

    /** @var Collection<int, \stdClass>|null */
    public $attachments;

    /** @var array<int, TemporaryUploadedFile> */
    #[Validate(['attachmentsInput.*' => 'mimetypes:application/pdf'])]
    public $attachmentsInput = [];

    /** @var TemporaryUploadedFile|null */
    #[Validate(['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=6000,max_height=6000'])]
    public $imageUpload;

    #[Locked]
    public ?string $imageToDelete = null;

    #[Locked]
    public ?string $attachmentToDelete = null;

    #[Locked]
    public ?string $attachmentToDeleteTitle = null;

    public function mount(int $id): void
    {
        $this->id = $id;

        $item = Item::findOrFail($id);
        $this->authorize('update', $item);

        // Load the form once; render() must not overwrite unsaved input
        $this->title = $item->title;
        $this->description = $item->description;
        $this->condition = $item->condition;
        $this->group = $item->group;
        $this->category = $item->category;
        $this->place = $item->place;
        $this->dateOfReceipt = $item->date_of_receipt;
        $this->dateOfRetirement = $item->date_of_retirement;
        $this->number = $item->number;
        $this->partOf = $item->parent_item;
        $this->supplier = $item->supplier;
        $this->guaranteeUntil = $item->guarantee_until;
        $this->acquisitionCost = $item->acquisition_cost;
        $this->project = implode(',', json_decode($item->project));
        $this->receipt = implode(',', json_decode($item->receipt));
        $this->dateOfAccounting = $item->date_of_accounting;
        $this->borrowable = $item->borrowable;
        $this->nextInspection = $item->next_technical_inspection;

        $this->loadAttachments();
    }

    /**
     * Load the attachments of the item, e.g. after uploading or deleting one.
     */
    private function loadAttachments(): void
    {
        $this->attachments = DB::table('inventory_attachments')->select('id', 'title', 'filename')->where('item_id', $this->id)->get();
    }

    public function render(): View
    {
        $item = Item::findOrFail($this->id);
        $items = Item::select('id', 'title')->orderBy('title')->get();
        $categories = Category::orderBy('title')->get();
        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();

        $images = InventoryImage::where('item_id', $this->id)->get();
        $this->pictures = [];
        foreach ($images as $image) {
            $pictureUrl = Storage::temporaryUrl('item-images/'.$image->filename.'_200.avif', now()->addMinutes(3005));
            $this->pictures[] = [
                'url' => $pictureUrl,
                'filename' => $image->filename,
            ];
        }

        return view('livewire.inventory.items.items-edit', [
            'item' => $item,
            'items' => $items,
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ])->title(__('inventory.editItem'));
    }

    public function cancelImageUpload(): void
    {
        $this->reset('imageUpload');
    }

    public function uploadImage(int $x, int $y, int $width, int $height): void
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $this->validateOnly('imageUpload');
        $upload = $this->imageUpload;
        abort_unless($upload instanceof TemporaryUploadedFile, 422);

        [$imageWidth, $imageHeight] = $this->displayedImageSize($upload->getRealPath());
        $x = min(max($x, 0), $imageWidth - 1);
        $y = min(max($y, 0), $imageHeight - 1);
        $width = max(min($width, $imageWidth - $x), 1);
        $height = max(min($height, $imageHeight - $y), 1);

        $largest = Image::fromPath($upload->getRealPath())
            ->crop($width, $height, $x, $y)
            ->resize(1000, 1000)
            ->toPng()
            ->toBytes();

        $imgID = Str::uuid();
        foreach ([200, 400, 600, 1000] as $size) {
            Storage::put("item-images/{$imgID}_{$size}.avif", Image::fromBytes($largest)->resize($size, $size)->toAvif()->toBytes());
        }

        InventoryImage::create([
            'item_id' => $this->id,
            'filename' => $imgID,
        ]);

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'add_image',
            'date' => now(),
        ]);

        $this->reset('imageUpload');

        Flux::toast(variant: 'success', text: trans('inventory.imageUploaded'));
    }

    /**
     * The browser and Intervention Image rotate photos according to their EXIF data.
     *
     * @return array{int, int}
     */
    private function displayedImageSize(string $path): array
    {
        [$width, $height, $type] = getimagesize($path) ?: abort(422);
        $exif = $type === IMAGETYPE_JPEG ? @exif_read_data($path) : false;
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        return $orientation >= 5 ? [$height, $width] : [$width, $height];
    }

    public function prepareDeleteImage(string $filename): void
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $this->imageToDelete = InventoryImage::where('item_id', $this->id)->where('filename', $filename)->firstOrFail()->filename;
        $this->modal('delete-image')->show();
    }

    public function deleteImage(string $filename): void
    {
        $this->authorize('update', Item::findOrFail($this->id));

        // Only images of this item, using the stored filename for the files
        $image = InventoryImage::where('item_id', $this->id)->where('filename', $filename)->firstOrFail();

        $sizes = [200, 400, 600, 1000];
        foreach ($sizes as $size) {
            Storage::delete('item-images/'.$image->filename.'_'.$size.'.avif');
        }

        $image->delete();

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'remove_image',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.imageDeleted'));
        $this->modal('delete-image')->close();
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

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'update_attachment',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.attachmentTitleUpdated'));
    }

    /**
     * Save the form, but ask first if this retires the item.
     */
    public function confirmSave(): void
    {
        $item = Item::findOrFail($this->id);
        $this->authorize('update', $item);

        if ($this->dateOfRetirement && ! $item->date_of_retirement) {
            $this->modal('retire')->show();
        } else {
            $this->save();
        }
    }

    public function save(): void
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $projectArray = [];
        if ($this->project !== null && $this->project !== '') {
            $projectArray = explode(',', $this->project);
            for ($i = 0; $i < count($projectArray); $i++) {
                $projectArray[$i] = trim($projectArray[$i]);
            }
        }

        $receiptArray = [];
        if ($this->receipt !== null && $this->receipt !== '') {
            $receiptArray = explode(',', $this->receipt);
            for ($i = 0; $i < count($receiptArray); $i++) {
                $receiptArray[$i] = trim($receiptArray[$i]);
            }
        }

        Item::where('id', $this->id)->update([
            'title' => $this->title,
            'description' => $this->description,
            'condition' => $this->condition,
            'group' => $this->group,
            'category' => $this->category,
            'place' => $this->place,
            'date_of_receipt' => ($this->dateOfReceipt !== '') ? $this->dateOfReceipt : null,
            'date_of_retirement' => ($this->dateOfRetirement !== '') ? $this->dateOfRetirement : null,
            'number' => $this->number,
            'parent_item' => $this->partOf !== '' ? $this->partOf : null,
            'supplier' => $this->supplier,
            'guarantee_until' => ($this->guaranteeUntil !== '') ? $this->guaranteeUntil : null,
            'acquisition_cost' => $this->acquisitionCost !== '' ? $this->acquisitionCost : null,
            'project' => json_encode($projectArray),
            'receipt' => json_encode($receiptArray),
            'date_of_accounting' => ($this->dateOfAccounting !== '') ? $this->dateOfAccounting : null,
            'borrowable' => $this->borrowable,
            'next_technical_inspection' => ($this->nextInspection !== '') ? $this->nextInspection : null,
        ]);

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.itemUpdated'));
        $this->modal('retire')->close();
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
