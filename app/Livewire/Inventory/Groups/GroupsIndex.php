<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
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

    public $ready = false;

    public function render()
    {
        $query = Group::orderBy('title', 'asc');
        
        if ($this->title != '') {
            $query->where('title', 'like', '%' . $this->title . '%');
        }
        
        if ($this->description != '') {
            $query->where('description', 'like', '%' . $this->description . '%');
        }

        if ($this->email != '') {
            $query->where('email', 'like', '%' . $this->email . '%');
        }

        $groups = $query->paginate(10);

        if (count($groups) > 0) {
            $this->ready = true;
        }

        return view('livewire.inventory.groups.groups-index', ['groups' => $groups]);
    }

    public function updating()
    {
        $this->resetPage();
    }
}
