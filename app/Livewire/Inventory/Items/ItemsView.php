<?php

namespace App\Livewire\Inventory\Items;

use App\Models\InventoryAttachment;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\LendingRequest;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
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
        return Item::where('items.id', $this->id)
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
    }

    private function loadParentItem($id)
    {
        return Item::select('title')->where('id', $id)->first();
    }

    private function loadLendings()
    {
        return LendingRequest::select(
                'lending_requests.id',
                'project_name',
                'number',
                'pickup',
                'return',
            )
            ->join('lending_items', 'lending_items.lending', '=', 'lending_requests.id')
            ->where('lending_items.item', $this->id)
            ->whereIn('lending_requests.status', [3, 4, 5])
            ->get();
    }

    public function render()
    {
        $item = $this->loadItem();
        $parentItem = $this->loadParentItem($item->parent_item);

        if (is_null($item)) {
            abort(404);
        }

        $images = InventoryImage::where('item_id', $this->id)->get();
        $pictures = [];
        foreach ($images as $image) {
            $pictureUrl = Storage::temporaryUrl('item-images/' . $image->filename . '_600.avif', now()->addMinutes(3005));
            array_push($pictures, ['url' => $pictureUrl, 'filename' => $image->filename]);
        }
        $attachments = InventoryAttachment::where('item_id', $this->id)->get();

        $lendings = $this->loadLendings();
        $lendingsForCalendar = [];
        foreach ($lendings as $lending) {
            if (Gate::check(['admin', 'ab', 'hv', 'kv'])) {
                $lendingData = [
                    'title' => $lending->project_name . ' (' . __('inventory.number') . ': ' . $lending->number . ')',
                    'start' => $lending->pickup,
                    'end' => $lending->return,
                    'url' => config('app.url') . '/lending/' . $lending->id,
                    'allDay' => true,
                ];
            } else {
                $lendingData = [
                    'title' => __('lending.lended') . ' (' . __('inventory.number') . ': ' . $lending->number . ')',
                    'start' => $lending->pickup,
                    'end' => $lending->return,
                    'allDay' => true,
                ];
            }
            array_push($lendingsForCalendar, $lendingData);
        }

        return view('livewire.inventory.items.items-view', [
            'item' => $item,
            'parentItem' => $parentItem,
            'pictures' => $pictures,
            'attachments' => $attachments,
            'lendings' => $lendingsForCalendar,
        ]);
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
                array_push($cart, $newCartItem);
                session()->put('cart', $cart);
                $this->dispatch('cart-updated');
                Flux::toast(variant: 'success', text: trans('inventory.itemAddedToCart'));
            } else {
                Flux::toast(variant: 'warning', text: trans('inventory.itemAlreadyInCart'));
            }
        }
    }

    public function retireItem($id)
    {
        $item = Item::where('id', $id)->update([
            'date_of_retirement' => date("Y-m-d"),
        ]);
    }

    public function exportPdf()
    {
        $item = $this->loadItem();
        $parentItem = $this->loadParentItem($item->parent_item);

        $pdf = Pdf::loadView('pdfs.item', [
            'item' => $item,
            'parentItem' => $parentItem,
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, 'item-' . $this->id . '.pdf');
    }

    public function downloadAttachment($filename)
    {
        return Storage::download('attachments/' . $filename);
    }
}
