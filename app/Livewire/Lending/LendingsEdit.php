<?php

namespace App\Livewire\Lending;

use App\Models\GroupRoles;
use App\Models\LendingEditHistory;
use App\Models\LendingRequest;
use Illuminate\Support\Facades\Request;
use Livewire\Component;

class LendingsEdit extends Component
{
    public $id;
    public $notFound = false;

    public $projectName;
    public $projectBegin;
    public $projectEnd;
    public $projectDescription;
    public $organization;
    public $name;
    public $username;
    public $address;
    public $email;
    public $phoneNumber;
    public $pickup;
    public $return;
    public $notes;
    public $editHistory = [];

    public function mount($id)
    {
        $this->id = $id;
    }
    
    public function render()
    {
        // Get the group ID from the lending request
        $groupAndUsername = LendingRequest::select('group_id', 'username')->where('id', $this->id)->first();
        if (is_null($groupAndUsername)) {
            abort(404);
        }
        $groupId = $groupAndUsername->group_id;

        // Get the group roles for the current user
        $idpGroups = GroupRoles::select('role')->where('group', $groupId)->get();
        $idpGroupRoles = [];
        foreach ($idpGroups as $group) {
            array_push($idpGroupRoles, $group->role);
        }

        // Check if the user belongs to one of the roles that allow access for lending officers
        $intersection = array_intersect($idpGroupRoles, json_decode(auth()->user()->groups));

        // Check if the user is an admin or belongs to specific groups that allow access
        // Return Forbidden error if not
        if (
            in_array(config('app.groups.admin'), json_decode(auth()->user()->groups)) ||
            in_array(config('app.groups.hv'), json_decode(auth()->user()->groups)) ||
            in_array(config('app.groups.kv'), json_decode(auth()->user()->groups)) ||
            count($intersection) > 0
        ) {
            $lending = LendingRequest::where('id', $this->id)->first();
            if (is_null($lending)) {
                $this->notFound = true;
            } else {
                $this->projectName = $lending->project_name;
                $this->projectDescription = $lending->project_description;
                $this->projectBegin = $lending->project_begin;
                $this->projectEnd = $lending->project_end;
                $this->organization = $lending->organization;
                $this->name = $lending->name;
                $this->username = $lending->username;
                $this->address = $lending->address;
                $this->email = $lending->email;
                $this->phoneNumber = $lending->phone;
                $this->pickup = $lending->pickup;
                $this->return = $lending->return;
                $this->notes = $lending->notes;
                if ($lending->edit_history) {
                    $this->editHistory = json_decode($lending->edit_history);
                }
            }
        } else {
            abort(403);
        }

        return view('livewire.lending.lendings-edit')->title($lending->project_name);
    }

    public function save()
    {
        LendingRequest::where('id', $this->id)->update([
            'project_name' => $this->projectName,
            'project_description' => $this->projectDescription,
            'project_begin' => $this->projectBegin,
            'project_end' => $this->projectEnd,
            'organization' => $this->organization,
            'name' => $this->name,
            'username' => $this->username,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phoneNumber,
            'pickup' => $this->pickup,
            'return' => $this->return,
            'notes' => $this->notes,
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'username' => auth()->user()->username,
            'action' => 'update',
            'date' => now(),
        ]);

        redirect()->route('lending-view', ['id' => $this->id]);
    }
}
