<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use Livewire\Component;
use Livewire\Attributes\Validate;

class GroupsAdd extends Component
{
    #[Validate('required')]
    public string $title;
    
    public ?string $description;

    #[Validate('required|email')]
    public string $email;

    public function render()
    {
        return view('livewire.inventory.groups.groups-add');
    }

    public function save()
    {
        $rolesArray = explode(',', $this->roles);
        for ($i = 0; $i < count($rolesArray); $i++) {
            $rolesArray[$i] = trim($rolesArray[$i]);
        }

        Group::create([
            'title' => $this->title,
            'description' => $this->description,
            'email' => $this->email,
        ]);
        
        $this->redirect('/inventory/groups', navigate: true); 
    }
}
