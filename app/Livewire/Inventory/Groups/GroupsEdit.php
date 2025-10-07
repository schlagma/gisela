<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GroupsEdit extends Component
{
    #[Locked]
    public $id;

    public $title;
    public $description;
    public $email;
    public $roles;

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        $group = Group::where('id', $this->id)->first();
        $this->title = $group->title;
        $this->description = $group->description;
        $this->email = $group->email;
        $this->roles = implode(',',json_decode($group->roles));
        return view('livewire.inventory.groups.groups-edit');
    }

    public function save()
    {
        $rolesArray = explode(',', $this->roles);
        for ($i = 0; $i < count($rolesArray); $i++) {
            $rolesArray[$i] = trim($rolesArray[$i]);
        }

        $item = Group::where('id', $this->id)->update([
            'title' => $this->title,
            'description' => $this->description,
            'email' => $this->email,
            'roles' => json_encode($rolesArray),
        ]);
        $this->redirect('/inventory/groups', navigate: true); 
    }
}
