<?php

namespace App\Livewire\Lending;

use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\LendingEditHistory;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LendingsEditItems extends Component
{
    #[Locked]
    public $id;

    public $items;

    public $selectedItems;

    /**
     * Load the lending request from the database, so authorization never relies on client state.
     */
    private function lendingRequest(): LendingRequest
    {
        return LendingRequest::findOrFail($this->id);
    }

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        $lending = $this->lendingRequest();
        $this->authorize('updateItems', $lending);
        $groupId = $lending->group_id;

        $this->lending = $lending;
        $this->items = DB::table('lending_items')
            ->where('lending', $this->id)
            ->join('items', 'items.id', '=', 'lending_items.item')
            ->join('places', 'places.id', '=', 'items.place')
            ->select(
                'items.id',
                'items.title',
                'items.image',
                'items.number as max_number',
                'places.id as place_id',
                'places.title as place_title',
                'lending_items.number',
            )
            ->get();

        $pictures = [];
        foreach ($this->items as $item) {
            $filename = InventoryImage::select('filename')->where('item_id', $item->id)->first();
            if ($filename) {
                $pictureUrl = Storage::temporaryUrl('item-images/' . $filename->filename . '_200.avif', now()->addMinutes(3005));
                $pictures[] = $pictureUrl;
            } else {
                $pictures[] = null;
            }
        }

        $this->rejectReason = $this->lending->reject_reason;
        $this->deposit = $this->lending->deposit;
        if ($this->lending->edit_history) {
            $historyArray = json_decode($lending->edit_history, true);
            $this->lastEdited = end($historyArray);
        }

        $itemIDs = [];
        foreach ($this->items as $item) {
            $itemIDs[] = $item->id;
        }

        $selectableItems = Item::select('id', 'title')
            ->where('borrowable', true)
            ->where('group', $groupId)
            ->whereNotIn('id', $itemIDs)
            ->orderBy('title')
            ->get();

        return view('livewire.lending.lendings-edit-items', [
            'pictures' => $pictures,
            'selectableItems' => $selectableItems,
        ])->title(__('lending.editItems'));
    }

    public function save()
    {
        $lending = $this->lendingRequest();
        $this->authorize('updateItems', $lending);

        foreach ($this->items as $item) {
            LendingItem::where('lending', $this->id)
                ->where('item', $item->id)
                ->update([
                    'number' => $item->number,
                ]);
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);
    }

    public function addItems()
    {
        $lending = $this->lendingRequest();
        $this->authorize('updateItems', $lending);

        $itemIds = Item::whereIn('id', (array) $this->selectedItems)
            ->where('group', $lending->group_id)
            ->where('borrowable', true)
            ->pluck('id');

        foreach ($itemIds as $item) {
            LendingItem::updateOrCreate([
                'lending' => $this->id,
                'item' => $item,
                'number' => 1,
            ]);
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);
    }

    public function removeItem($id)
    {
        $this->authorize('updateItems', $this->lendingRequest());

        LendingItem::where('lending', $this->id)->where('item', $id)->delete();

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);
    }
}
