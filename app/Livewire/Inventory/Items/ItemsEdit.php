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
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Validate;
 
class ItemsEdit extends Component
{
    use WithFileUploads;

    #[Locked]
    public $id;

    #[Validate('required')]
    public $title = "";

    public $description = "";
    public $condition = "";
    public $group = 1;
    public $category = 1;
    public $place = 1;
    public $dateOfReceipt = "";
    public $dateOfRetirement = "";

    #[Validate('numeric')]
    public $number = 1;

    public $partOf = "";
    public $supplier = "";
    public $guaranteeUntil = "";
    public $acquisitionCost = 0.0;
    public $project = [];
    public $receipt = [];
    public $dateOfAccounting = "";
    public $borrowable = false;
    public $nextInspection = "";

    public array $pictures = [];
    public $attachments;

    #[Validate(['attachmentsInput.*' => 'mimetypes:application/pdf'])]
    public $attachmentsInput = [];

    public function mount($id)
    {
        $this->id = $id;

        $this->authorize('update', Item::findOrFail($id));
    }

    public function render()
    {
        $item = Item::where('id', $this->id)->first();
        $items = Item::select('id', 'title')->orderBy('title')->get();
        $categories = Category::orderBy('title')->get();
        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();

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
        $this->project = implode(',',json_decode($item->project));
        $this->receipt = implode(',',json_decode($item->receipt));
        $this->dateOfAccounting = $item->date_of_accounting;
        $this->borrowable = $item->borrowable;
        $this->nextInspection = $item->next_technical_inspection;

        $images = InventoryImage::where('item_id', $this->id)->get();
        $this->pictures = [];
        foreach ($images as $image) {
            $pictureUrl = Storage::temporaryUrl('item-images/' . $image->filename . '_200.avif', now()->addMinutes(3005));
            $this->pictures[] = [
                'url' => $pictureUrl,
                'filename' => $image->filename,
            ];
        }

        $this->attachments = DB::table('inventory_attachments')->select('id', 'title', 'filename')->where('item_id', $this->id)->get();
        
        return view('livewire.inventory.items.items-edit', [
            'item' => $item,
            'items' => $items,
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ])->title(__('inventory.editItem'));
    }

    public function uploadImage($imageString)
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $imgID = Str::uuid();
        $img = imagecreatefromstring(base64_decode(str_replace('data:image/jpeg;base64,', '', $imageString)));
        $sizes = [200, 400, 600, 1000];

        foreach ($sizes as $size) {
            $imgFileName = $imgID . '_' . $size . '.avif';
            $width = imagesx($img);
            $height = imagesy($img);
            $thumb = imagecreatetruecolor($size, $size);
            imagecopyresized($thumb, $img, 0, 0, 0, 0, $size, $size, $width, $height);

            ob_start();
            imageavif($thumb, NULL);
            $imgResult = ob_get_clean();

            Storage::put('item-images/' . $imgFileName, $imgResult);
        }

        InventoryImage::create([
            'item_id' => $this->id,
            'filename' => $imgID,
        ]);

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'add_image',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.imageUploaded'));
    }

    public function deleteImage($filename)
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $sizes = [200, 400, 600, 1000];
        foreach ($sizes as $size) {
            Storage::delete('item-images/' . $filename . '_' . $size . '.avif');
        }

        InventoryImage::where('filename', $filename)->delete();

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'remove_image',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.imageDeleted'));
    }

    public function removeAttachmentFromInput($index)
    {
        $attachment = $this->attachmentsInput[$index];
        $attachment->delete();
        unset($this->attachmentsInput[$index]);
        $this->attachmentsInput = array_values($this->attachmentsInput);
    }

    public function uploadAttachments()
    {
        $this->authorize('update', Item::findOrFail($this->id));

        foreach ($this->attachmentsInput as $file) {
            $filename = Str::uuid() . '.pdf';
            $file->storeAs('attachments', $filename);
            InventoryAttachment::create([
                'item_id' => $this->id,
                'title' => $file->getClientOriginalName(),
                'filename' => $filename,
            ]);
        }

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'add_attachment',
            'date' => now(),
        ]);

        $this->attachmentsInput = [];
        
        Flux::toast(variant: 'success', text: trans('inventory.attachmentsAdded'));
    }

    public function updateAttachmentTitle($key)
    {
        $this->authorize('update', Item::findOrFail($this->id));

        InventoryAttachment::updateOrCreate(
            [
                'id' => $this->attachments[$key]->id
            ],
            [
                'title' => $this->attachments[$key]->title,
            ]
        );

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'update_attachment',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.attachmentTitleUpdated'));
    }

    public function save()
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $projectArray = [];
        if ($this->project != null && $this->project != '') {
            $projectArray = explode(',', $this->project);
            for ($i = 0; $i < count($projectArray); $i++) {
                $projectArray[$i] = trim($projectArray[$i]);
            }
        }

        $receiptArray = [];
        if ($this->receipt != null && $this->receipt != '') {
            $receiptArray = explode(',', $this->receipt);
            for ($i = 0; $i < count($receiptArray); $i++) {
                $receiptArray[$i] = trim($receiptArray[$i]);
            }
        }

        $item = Item::where('id', $this->id)->update([
            'title' => $this->title,
            'description' => $this->description,
            'condition' => $this->condition,
            'group' => $this->group,
            'category' => $this->category,
            'place' => $this->place,
            'date_of_receipt' => ($this->dateOfReceipt !== '') ? $this->dateOfReceipt : null,
            'date_of_retirement' => ($this->dateOfRetirement !== '') ? $this->dateOfRetirement : null,
            'number' => $this->number,
            'parent_item' => $this->partOf,
            'supplier' => $this->supplier,
            'guarantee_until' => $this->guaranteeUntil,
            'acquisition_cost' => $this->acquisitionCost,
            'project' => json_encode($projectArray),
            'receipt' => json_encode($receiptArray),
            'date_of_accounting' => ($this->dateOfAccounting !== '') ? $this->dateOfAccounting : null,
            'borrowable' => $this->borrowable,
            'next_technical_inspection' => ($this->nextInspection !== '') ? $this->nextInspection : null,
        ]);

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.itemUpdated'));
    }

    public function downloadAttachment($filename)
    {
        return Storage::download('attachments/' . $filename);
    }

    public function deleteAttachment($filename)
    {
        $this->authorize('update', Item::findOrFail($this->id));
        
        $deletedDB = InventoryAttachment::where('filename', $filename)->delete();
        $deletedStorage = Storage::delete('attachments/' . $filename);

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'remove_attachment',
            'date' => now(),
        ]);

        if ($deletedDB && $deletedStorage) {
            Flux::toast(variant: 'success', text: trans('inventory.attachmentDeleted'));
        } else {
            Flux::toast(variant: 'danger', text: trans('inventory.attachmentDeletionFailed'));
        }
    }
}
