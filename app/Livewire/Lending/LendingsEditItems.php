<?php

namespace App\Livewire\Lending;

use App\Models\GroupRoles;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\LendingEditHistory;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class LendingsEditItems extends Component
{
    #[Locked]
    public $id;

    public $items;

    public $selectedItems;

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        // Get the group ID from the lending request
        $groupUsernameStatus = LendingRequest::select('group_id', 'username', 'status')->where('id', $this->id)->first();
        
        // Send Not Found error if lending does not exist
        if (is_null($groupUsernameStatus)) {
            abort(404);
        }

        // Send Forbidden error if lending is not new, in process or ready
        if ($groupUsernameStatus->status > 3) {
            abort(403);
        }

        // Extract the group ID
        $groupId = $groupUsernameStatus->group_id;

        // Get the group roles for the current user
        $idpGroups = GroupRoles::select('role')->where('group', $groupId)->get();
        $idpGroupRoles = [];
        foreach ($idpGroups as $group) {
            array_push($idpGroupRoles, $group->role);
        }

        // Check if the user belongs to one of the roles that allow access for lending officers
        $intersection = array_intersect($idpGroupRoles, json_decode(auth()->user()->groups));

        // Check if the user is an admin or belongs to specific groups that allow access
        // Return Forbidden error if not
        if (
            in_array(config('app.groups.admin'), json_decode(auth()->user()->groups)) ||
            in_array(config('app.groups.hv'), json_decode(auth()->user()->groups)) ||
            in_array(config('app.groups.kv'), json_decode(auth()->user()->groups)) ||
            count($intersection) > 0
        ) {
            $this->lending = LendingRequest::where('id', $this->id)->first();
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
                    array_push($pictures, $pictureUrl);
                } else {
                    array_push($pictures, null);
                }
            }

            $this->rejectReason = $this->lending->reject_reason;
            $this->deposit = $this->lending->deposit;
            if ($this->lending->edit_history) {
                $historyArray = json_decode($lending->edit_history, true);
                $this->lastEdited = end($historyArray);
            }
        } else {
            abort(403);
        }

        $itemIDs = [];
        foreach ($this->items as $item) {
            array_push($itemIDs, $item->id);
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
            'username' => auth()->user()->username,
            'action' => 'update',
            'date' => now(),
        ]);
    }

    public function addItems()
    {
        foreach ($this->selectedItems as $item) {
            LendingItem::updateOrCreate([
                'lending' => $this->id,
                'item' => $item,
                'number' => 1,
            ]);
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'username' => auth()->user()->username,
            'action' => 'update',
            'date' => now(),
        ]);
    }

    public function removeItem($id)
    {
        LendingItem::where('lending', $this->id)->where('item', $id)->delete();

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'username' => auth()->user()->username,
            'action' => 'update',
            'date' => now(),
        ]);
    }
}
