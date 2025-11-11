<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use App\Models\GroupRoles;
use Illuminate\Http\Request;
use Livewire\Component;

class GroupsView extends Component
{
    public function render(Request $request)
    {
        $group = Group::where('id', $request->id)->first();

        if (is_null($group)) {
            abort(404);
        }

        $roles = GroupRoles::select('role')->where('group', $request->id)->get();

        return view('livewire.inventory.groups.groups-view', [
            'group' => $group,
            'roles' => $roles,
        ]);
    }
}
