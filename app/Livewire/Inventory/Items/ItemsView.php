<?php

namespace App\Livewire\Inventory\Items;

use App\Models\InventoryAttachment;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\LendingRequest;
use Flux\Flux;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Barryvdh\DomPDF\Facade\Pdf;

class ItemsView extends Component
{
    #[Locked]
    public $id;

    public function mount($id)
    {
        $this->id = $id;
    }

    private function loadItem()
    {
        $item = Item::where('items.id', $this->id)
            ->join('categories', 'categories.id', '=', 'items.category')
            ->join('groups', 'groups.id', '=', 'items.group')
            ->join('places', 'places.id', '=', 'items.place')
            ->select(
                'items.id',
                'items.title',
                'items.description',
                'items.condition',
                'items.category as category_id',
                'categories.title as category',
                'items.group as group_id',
                'groups.title as group',
                'items.place as place_id',
                'places.title as place',
                'places.description as place_description',
                'places.latitude',
                'places.longitude',
                'items.number',
                'items.date_of_receipt',
                'items.date_of_retirement',
                'items.date_of_accounting',
                'items.acquisition_cost',
                'items.project',
                'items.receipt',
                'items.supplier',
                'items.guarantee_until',
                'items.next_technical_inspection',
                'items.borrowable',
                'items.parent_item',
                'items.image',
            )->first();

        $item->description = strip_tags($item->description, '<p><br><ul><ol><li><a><strong><em><u><s><sup><sub>');
        $item->condition = strip_tags($item->condition, '<p><br><ul><ol><li><a><strong><em><u><s><sup><sub>');

        return $item;
    }

    private function loadParentItem($id)
    {
        return Item::select('title')->where('id', $id)->first();
    }

    public function render()
    {
        $item = $this->loadItem();

        if (is_null($item)) {
            abort(404);
        }
        
        $parentItem = $this->loadParentItem($item->parent_item);

        // Get the images associated with the item
        $images = InventoryImage::where('item_id', $this->id)->get();
        $pictures = [];
        // Create a temporary URL for each image and add it to the pictures array
        foreach ($images as $image) {
            $pictureUrl = Storage::temporaryUrl('item-images/' . $image->filename . '_600.avif', now()->addMinutes(3005));
            $pictures[] = [
                'url' => $pictureUrl,
                'filename' => $image->filename,
            ];
        }

        // Get the attachments associated with the item
        $attachments = InventoryAttachment::where('item_id', $this->id)->get();

        // The item as stored, for authorization (the loaded item contains joined titles)
        $record = Item::findOrFail($this->id);

        // Get edit history if the user may view it
        $history = null;
        if (Gate::allows('viewHistory', $record)) {
            $history = ItemEditHistory::where('item', $this->id)->get();
        }

        return view('livewire.inventory.items.items-view', [
            'item' => $item,
            'record' => $record,
            'parentItem' => $parentItem,
            'pictures' => $pictures,
            'attachments' => $attachments,
            'history' => $history,
        ])->title($item->title);
    }

    public function addToCart($id)
    {
        $cart = session()->get('cart');
        if (!$cart) {
            $cart = [ ['id' => $id, 'number' => 1] ];
            session()->put('cart', $cart);
            $this->dispatch('cart-updated');
            Flux::toast(variant: 'success', text: trans('inventory.itemAddedToCart'));
        } else {
            $searchResult = array_filter($cart, function($subarray) use ($id) {
                return isset($subarray['id']) && $subarray['id'] == $id;
            });
            if (empty($searchResult)) {
                $newCartItem = ['id' => $id, 'number' => 1];
                $cart[] = $newCartItem;
                session()->put('cart', $cart);
                $this->dispatch('cart-updated');
                Flux::toast(variant: 'success', text: trans('inventory.itemAddedToCart'));
            } else {
                Flux::toast(variant: 'warning', text: trans('inventory.itemAlreadyInCart'));
            }
        }
    }

    public function retireItem()
    {
        $this->authorize('retire', Item::findOrFail($this->id));

        $item = Item::where('id', $this->id)->update([
            'date_of_retirement' => date("Y-m-d"),
        ]);

        if ($item) {
            Flux::toast(variant: 'success', text: trans('inventory.itemRetired'));
        } else {
            Flux::toast(variant: 'danger', text: trans('inventory.itemRetirementFailed'));
        }

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'retire',
            'date' => now(),
        ]);

        $this->modal('retire-item')->close();
    }

    public function exportPdf()
    {
        $item = $this->loadItem();
        $parentItem = $this->loadParentItem($item->parent_item);

        $pdf = Pdf::loadView('pdfs.item', [
            'item' => $item,
            'record' => $record,
            'parentItem' => $parentItem,
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, strtolower(__('inventory.item')) . '_' . $this->id . '_' . date("Ymd") . date("His") . '.pdf');
    }

    public function downloadAttachment($filename)
    {
        return Storage::download('attachments/' . $filename);
    }
}
