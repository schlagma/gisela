<?php

namespace App\Livewire\Lending;

use App\Models\GroupRoles;
use App\Models\InventoryImage;
use App\Models\LendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class LendingsEditItems extends Component
{
    #[Locked]
    public $id;

    public $items;

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        // Get the group ID from the lending request
        $groupAndUsername = LendingRequest::select('group_id', 'username')->where('id', $this->id)->first();
        if (is_null($groupAndUsername)) {
            abort(404);
        }
        $groupId = $groupAndUsername->group_id;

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
            in_array(env('GROUP_ADMIN', 'admin'), json_decode(auth()->user()->groups)) ||
            in_array(env('GROUP_AB', 'hv'), json_decode(auth()->user()->groups)) ||
            in_array(env('GROUP_KV', 'kv'), json_decode(auth()->user()->groups)) ||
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
        return view('livewire.lending.lendings-edit-items', [
            'pictures' => $pictures,
        ]);
    }
}
