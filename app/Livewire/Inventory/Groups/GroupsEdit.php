<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use App\Models\GroupRoles;
use Flux\Flux;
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

    public string $newRole = "";

    public function mount($id)
    {
        $this->authorize('groups.update');

        $this->id = $id;
    }

    public function render()
    {
        $group = Group::where('id', $this->id)->first();
        $this->title = $group->title;
        $this->description = $group->description;
        $this->email = $group->email;

        $this->roles = GroupRoles::select('id', 'role')->where('group', $this->id)->get();

        return view('livewire.inventory.groups.groups-edit')->title(__('inventory.editGroup'));
    }

    public function save()
    {
        $this->authorize('groups.update');

        Group::where('id', $this->id)->update([
            'title' => $this->title,
            'description' => $this->description,
            'email' => $this->email,
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.groupUpdated'));
    }

    public function addRole()
    {
        $this->authorize('groups.update');

        GroupRoles::create([
            'group' => $this->id,
            'role' => trim($this->newRole),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.roleAdded'));
    }

    public function removeRole($id)
    {
        $this->authorize('groups.update');

        GroupRoles::where('id', $id)->delete();

        Flux::toast(variant: 'success', text: trans('inventory.roleRemoved'));
    }
}
