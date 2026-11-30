<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\Item;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GroupsView extends Component
{
    #[Locked]
    public $id;
    
    public $group;

    public $items = [];

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        $this->group = Group::where('id', $this->id)->first();

        if (is_null($this->group)) {
            abort(404);
        }

        $roles = GroupRoles::select('role')->where('group', $this->id)->get();

        return view('livewire.inventory.groups.groups-view', [
            'roles' => $roles,
        ])->title($this->group->title);
    }

    public function checkUsage()
    {
        $this->authorize('groups.delete');
        
        $this->items = Item::select('id', 'title')->where('group', $this->id)->get();
        $group = Group::select('title')->where('id', $this->id)->first();
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete()
    {
        $this->authorize('groups.delete');
        
        Group::where('id', $this->id)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.groupDeleted', ['group' => $this->group->title]));
        $this->redirect('/inventory/groups', navigate: true);
    }
}
