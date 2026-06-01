<?php

namespace App\Livewire\Inventory\Items;

use App\Models\GroupRoles;
use App\Models\Item;
use App\Models\LendingRequest;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ConfirmedLendings extends Component
{
    #[Locked]
    public $id;

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        // Get the group ID and date of retirement of the item
        $item = Item::select('group', 'date_of_retirement')->where('id', $this->id)->first();
        if (is_null($item->group) || $item->date_of_retirement) {
            abort(404);
        }

        // Get the group roles for the current user
        $idpGroups = GroupRoles::select('role')->where('group', $item->group)->get();
        $idpGroupRoles = [];
        foreach ($idpGroups as $group) {
            array_push($idpGroupRoles, $group->role);
        }

        // Check if the user belongs to one of the roles that allow access for lending officers
        $intersection = array_intersect($idpGroupRoles, json_decode(auth()->user()->groups));

        // Get all lendings for this item
        $lendings = LendingRequest::select(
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

        $lendingsForCalendar = [];
        foreach ($lendings as $lending) {
            // Check if the user is an admin or belongs to specific groups that allow access
            if (Gate::check(['admin', 'hv', 'kv']) || count($intersection) > 0) {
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

        return view('livewire.inventory.items.confirmed-lendings', [
            'lendings' => $lendingsForCalendar,
        ])->title(__('inventory.confirmedLendings'));
    }
}
