<?php

namespace App\Livewire\Lending;

use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\LendingEditHistory;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LendingsEditItems extends Component
{
    #[Locked]
    public int $id;

    /** @var Collection<int, \stdClass>|null */
    public $items;

    /** @var array<int, string>|null */
    public $selectedItems;

    #[Locked]
    public ?int $itemToRemoveId = null;

    #[Locked]
    public ?string $itemToRemoveTitle = null;

    /**
     * Load the lending request from the database, so authorization never relies on client state.
     */
    private function lendingRequest(): LendingRequest
    {
        return LendingRequest::findOrFail($this->id);
    }

    /**
     * Return the authenticated user; all routes of this component require authentication.
     */
    private function currentUser(): User
    {
        return auth()->user() ?? abort(401);
    }

    public function mount(int $id): void
    {
        $this->id = $id;

        $this->authorize('updateItems', $this->lendingRequest());
        $this->loadItems();
    }

    /**
     * Load the items of the lending request. Numbers the user entered but did
     * not save yet are kept for items that are still part of the lending.
     */
    private function loadItems(): void
    {
        $unsavedNumbers = collect($this->items ?? [])->pluck('number', 'id');

        $items = DB::table('lending_items')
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

        foreach ($items as $item) {
            $item->number = $unsavedNumbers[$item->id] ?? $item->number;
        }

        $this->items = $items;
    }

    public function render(): View
    {
        $lending = $this->lendingRequest();
        $this->authorize('updateItems', $lending);
        $groupId = $lending->group_id;

        $pictures = [];
        foreach ($this->items ?? [] as $item) {
            $filename = InventoryImage::select('filename')->where('item_id', $item->id)->first();
            if ($filename) {
                $pictureUrl = Storage::temporaryUrl('item-images/'.$filename->filename.'_200.avif', now()->addMinutes(3005));
                $pictures[] = $pictureUrl;
            } else {
                $pictures[] = null;
            }
        }

        $itemIDs = [];
        foreach ($this->items ?? [] as $item) {
            $itemIDs[] = $item->id;
        }

        $selectableItems = Item::select('id', 'title')
            ->where('borrowable', true)
            ->where('group', $groupId)
            ->whereNotIn('id', $itemIDs)
            ->orderBy('title')
            ->get();

        return view('livewire.lending.lendings-edit-items', [
            'lending' => $lending,
            'pictures' => $pictures,
            'selectableItems' => $selectableItems,
        ])->title(__('lending.editItems'));
    }

    public function save(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('updateItems', $lending);

        // The numbers come from the browser: validate them against the stock of each item
        $stock = Item::whereIn('id', LendingItem::where('lending', $this->id)->select('item'))->pluck('number', 'id');
        $data = [];
        $rules = [];
        foreach ($this->items ?? [] as $index => $item) {
            $data["items.{$index}.number"] = $item->number;
            $rules["items.{$index}.number"] = ['required', 'integer', 'min:1', 'max:'.($stock[$item->id] ?? 0)];
        }
        Validator::make(Arr::undot($data), $rules)->validate();

        $changed = 0;
        foreach ($this->items ?? [] as $item) {
            $changed += LendingItem::where('lending', $this->id)
                ->where('item', $item->id)
                ->where('number', '!=', $item->number)
                ->update([
                    'number' => $item->number,
                ]);
        }
        if ($changed > 0) {
            $lending->resetApprovals($this->currentUser());
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);
    }

    public function addItems(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('updateItems', $lending);

        $itemIds = Item::whereIn('id', (array) $this->selectedItems)
            ->where('group', $lending->group_id)
            ->where('borrowable', true)
            ->pluck('id');

        $added = false;
        foreach ($itemIds as $item) {
            $lendingItem = LendingItem::firstOrCreate(
                ['lending' => $this->id, 'item' => $item],
                ['number' => 1],
            );
            $added = $added || $lendingItem->wasRecentlyCreated;
        }
        if ($added) {
            $lending->resetApprovals($this->currentUser());
        }

        $this->loadItems();

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);
    }

    public function prepareRemoveItem(int $id): void
    {
        $this->authorize('updateItems', $this->lendingRequest());

        $item = Item::whereIn('id', LendingItem::where('lending', $this->id)->select('item'))->findOrFail($id);
        $this->itemToRemoveId = $item->id;
        $this->itemToRemoveTitle = $item->title;
        $this->modal('remove-item')->show();
    }

    public function removeItem(int|string $id): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('updateItems', $lending);

        if (LendingItem::where('lending', $this->id)->where('item', $id)->delete() > 0) {
            $lending->resetApprovals($this->currentUser());
        }

        $this->loadItems();

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);

        $this->modal('remove-item')->close();
    }
}
