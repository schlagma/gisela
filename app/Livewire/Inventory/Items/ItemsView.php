<?php

namespace App\Livewire\Inventory\Items;

use App\Models\InventoryAttachment;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Pdf\ItemPdf;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemsView extends Component
{
    #[Locked]
    public int $id;

    /** @var array<string, string> */
    protected $listeners = ['item-files-changed' => '$refresh'];

    public function mount(int $id): void
    {
        $this->id = $id;
    }

    private function loadItem(): Item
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
            )->firstOrFail();

        $item->description = RichText::sanitize($item->description);
        $item->condition = RichText::sanitize($item->condition);

        return $item;
    }

    private function loadParentItem(?int $id): ?Item
    {
        return Item::select('title')->where('id', $id)->first();
    }

    public function render(): View
    {
        $item = $this->loadItem();

        $parentItem = $this->loadParentItem($item->parent_item);

        // Get the images associated with the item
        $images = InventoryImage::where('item_id', $this->id)->get();
        $pictures = [];
        // Create a temporary URL for each image and add it to the pictures array
        foreach ($images as $image) {
            $pictureUrl = Storage::temporaryUrl('item-images/'.$image->filename.'_600.avif', now()->addMinutes(3005));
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

    public function addToCart(): void
    {
        $id = $this->id;
        $item = Item::findOrFail($id);
        if (! $item->borrowable || $item->date_of_retirement) {
            abort(403);
        }

        $cart = session()->get('cart');
        if (! $cart) {
            $cart = [['id' => $id, 'number' => 1]];
            session()->put('cart', $cart);
            $this->dispatch('cart-updated');
            Flux::toast(variant: 'success', text: trans('inventory.itemAddedToCart'));
        } else {
            $searchResult = array_filter($cart, fn (array $subarray): bool => isset($subarray['id']) && $subarray['id'] == $id);
            if ($searchResult === []) {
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

    public function retireItem(): void
    {
        $this->authorize('retire', Item::findOrFail($this->id));

        $item = Item::where('id', $this->id)->update([
            'date_of_retirement' => date('Y-m-d'),
        ]);

        if ($item) {
            Flux::toast(variant: 'success', text: trans('inventory.itemRetired'));
        } else {
            Flux::toast(variant: 'danger', text: trans('inventory.itemRetirementFailed'));
        }

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'retire',
            'date' => now(),
        ]);

        $this->modal('retire-item')->close();
    }

    public function exportPdf(): StreamedResponse
    {
        $item = $this->loadItem();
        $parentItem = $this->loadParentItem($item->parent_item);

        $pdf = new ItemPdf()->render($item, $parentItem);

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf;
        }, strtolower(__('inventory.item')).'_'.$this->id.'_'.date('Ymd').date('His').'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function downloadAttachment(string $filename): StreamedResponse
    {
        // Only attachments of this item, using the stored filename for the file
        $attachment = InventoryAttachment::where('item_id', $this->id)->where('filename', $filename)->firstOrFail();

        return Storage::download('attachments/'.$attachment->filename);
    }
}
