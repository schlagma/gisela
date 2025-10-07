<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use Illuminate\Http\Request;
use Livewire\Component;

class GroupsView extends Component
{
    public function render(Request $request)
    {
        $group = Group::where('id', $request->id)->first();
        
        $notFound = false;
        if (is_null($group)) {
            $notFound = true;
        }

        return view('livewire.inventory.groups.groups-view', [
            'group' => $group,
            'notFound' => $notFound,
        ]);
    }
}
