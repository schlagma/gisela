<?php

namespace App\Livewire\Lending;

use App\Models\GroupRoles;
use App\Models\LendingEditHistory;
use App\Models\LendingRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Request;
use Livewire\Component;

class LendingsEdit extends Component
{
    public $id;

    public $projectName;
    public $projectBegin;
    public $projectEnd;
    public $projectDescription;
    public $organization;
    public $name;
    public $userId;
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

        $lending = $this->authorizeAccess();

        $this->projectName = $lending->project_name;
        $this->projectDescription = $lending->project_description;
        $this->projectBegin = $lending->project_begin;
        $this->projectEnd = $lending->project_end;
        $this->organization = $lending->organization;
        $this->name = $lending->name;
        $this->userId = $lending->user_id;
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

    public function render()
    {
        return view('livewire.lending.lendings-edit', [
            'users' => User::select('id', 'name', 'username')->orderBy('name')->get(),
        ])->title($this->projectName);
    }

    /**
     * Return the lending request if the current user may edit it.
     * Abort with Not Found or Forbidden otherwise.
     */
    private function authorizeAccess(): LendingRequest
    {
        $lending = LendingRequest::where('id', $this->id)->first();
        if (is_null($lending)) {
            abort(404);
        }

        // Get the group roles for the group of the lending request
        $idpGroups = GroupRoles::select('role')->where('group', $lending->group_id)->get();
        $idpGroupRoles = [];
        foreach ($idpGroups as $group) {
            $idpGroupRoles[] = $group->role;
        }

        // Check if the user belongs to one of the roles that allow access for lending officers
        $userGroups = json_decode(auth()->user()->groups);
        $intersection = array_intersect($idpGroupRoles, $userGroups);

        // Check if the user is an admin or belongs to specific groups that allow access
        if (
            in_array(config('app.groups.admin'), $userGroups) ||
            in_array(config('app.groups.hv'), $userGroups) ||
            in_array(config('app.groups.kv'), $userGroups) ||
            count($intersection) > 0
        ) {
            return $lending;
        }

        abort(403);
    }

    public function save()
    {
        $this->authorizeAccess();

        $data = [
            'project_name' => $this->projectName,
            'project_description' => $this->projectDescription,
            'project_begin' => $this->projectBegin,
            'project_end' => $this->projectEnd,
            'organization' => $this->organization,
            'name' => $this->name,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phoneNumber,
            'pickup' => $this->pickup,
            'return' => $this->return,
            'notes' => $this->notes,
        ];

        // Only admins may assign the lending request to another user
        if (Gate::allows('admin')) {
            $data['user_id'] = User::findOrFail($this->userId)->id;
        }

        LendingRequest::where('id', $this->id)->update($data);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);

        redirect()->route('lending-view', ['id' => $this->id]);
    }
}
