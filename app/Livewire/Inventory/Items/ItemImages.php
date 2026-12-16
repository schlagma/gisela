<?php

namespace App\Livewire\Inventory\Items;

use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\ItemEditHistory;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ItemImages extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $id;

    #[Locked]
    public bool $iconOnly = false;

    /** @var TemporaryUploadedFile|null */
    #[Validate(['required', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240', 'dimensions:max_width=6000,max_height=6000'])]
    public $imageUpload;

    #[Locked]
    public ?string $imageToDelete = null;

    public function mount(int $id): void
    {
        $this->id = $id;

        $this->authorize('update', Item::findOrFail($id));
    }

    public function render(): View
    {
        $pictures = [];
        foreach (InventoryImage::where('item_id', $this->id)->get() as $image) {
            $pictures[] = [
                'url' => Storage::temporaryUrl('item-images/'.$image->filename.'_200.avif', now()->addMinutes(3005)),
                'filename' => $image->filename,
            ];
        }

        return view('livewire.inventory.items.item-images', ['pictures' => $pictures]);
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
        $this->dispatch('item-files-changed');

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
        $this->dispatch('item-files-changed');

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
}
