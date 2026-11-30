<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use Flux\Flux;
use Livewire\Component;
use Livewire\Attributes\Validate;

class GroupsAdd extends Component
{
    #[Validate('required')]
    public string $title;
    
    public $description;

    #[Validate('required|email')]
    public $email;

    public function render()
    {
        $this->authorize('groups.create');

        return view('livewire.inventory.groups.groups-add')->title(__('inventory.addGroup'));
    }

    public function save()
    {
        $this->authorize('groups.create');

        $this->validate();

        Group::create([
            'title' => $this->title,
            'description' => $this->description,
            'email' => $this->email,
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.groupAdded', ['group' => $this->title]));
        
        $this->redirect('/inventory/groups', navigate: true); 
    }
}
