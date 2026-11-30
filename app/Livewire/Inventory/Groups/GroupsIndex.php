<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use App\Models\Item;
use Flux\Flux;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class GroupsIndex extends Component
{
    use WithPagination;
    
    #[Url]
    public $title = '';

    #[Url]
    public $email = '';

    #[Url]
    public $description = '';

    public $groupToDeleteID;
    public $groupToDeleteTitle = '';
    public $items = [];

    public function render()
    {
        $query = Group::orderBy('title', 'asc');
        
        if ($this->title != '') {
            $query->whereLike('title', '%' . $this->title . '%');
        }
        
        if ($this->description != '') {
            $query->whereLike('description', '%' . $this->description . '%');
        }

        if ($this->email != '') {
            $query->whereLike('email', '%' . $this->email . '%');
        }

        $groups = $query->paginate(10);

        return view('livewire.inventory.groups.groups-index', ['groups' => $groups])->title(__('inventory.groupsTitle'));
    }

    public function updating()
    {
        $this->resetPage();
    }

    public function checkUsage($id)
    {
        $this->authorize('groups.delete');
        
        $this->items = Item::select('id', 'title')->where('group', $id)->get();
        $group = Group::select('title')->where('id', $id)->first();
        $this->groupToDeleteID = $id;
        $this->groupToDeleteTitle = $group->title;
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete()
    {
        $this->authorize('groups.delete');
        
        Group::where('id', $this->groupToDeleteID)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.groupDeleted', ['group' => $this->groupToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
