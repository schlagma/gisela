<?php

namespace App\Livewire\Lending;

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
            'lending' => LendingRequest::findOrFail($this->id),
            'users' => User::select('id', 'name', 'username')->orderBy('name')->get(),
        ])->title($this->projectName);
    }

    /**
     * Return the lending request if the current user may edit it.
     */
    private function authorizeAccess(): LendingRequest
    {
        $lending = LendingRequest::findOrFail($this->id);
        $this->authorize('update', $lending);

        return $lending;
    }

    public function save()
    {
        $lending = $this->authorizeAccess();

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
        if (Gate::allows('assignUser', $lending)) {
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
