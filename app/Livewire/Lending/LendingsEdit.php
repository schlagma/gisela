<?php

namespace App\Livewire\Lending;

use App\Models\LendingEditHistory;
use App\Models\LendingRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LendingsEdit extends Component
{
    /**
     * What the approvals are based on; contact details can change without a new approval.
     */
    private const array APPROVED_FIELDS = [
        'project_name',
        'project_description',
        'organization',
        'name',
        'notes',
    ];

    private const array APPROVED_DATES = ['project_begin', 'project_end', 'pickup', 'return'];

    #[Locked]
    public int $id;

    /** @var string|null */
    public $projectName;

    /** @var string|null */
    public $projectBegin;

    /** @var string|null */
    public $projectEnd;

    /** @var string|null */
    public $projectDescription;

    /** @var string|null */
    public $organization;

    /** @var string|null */
    public $name;

    /** @var int|string|null */
    public $userId;

    /** @var string|null */
    public $address;

    /** @var string|null */
    public $email;

    /** @var string|null */
    public $phoneNumber;

    /** @var string|null */
    public $pickup;

    /** @var string|null */
    public $return;

    /** @var string|null */
    public $notes;

    /** @var array<mixed> */
    public $editHistory = [];

    public function mount(int $id): void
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
    }

    public function render(): View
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

    /**
     * Return the authenticated user; all routes of this component require authentication.
     */
    private function currentUser(): User
    {
        return auth()->user() ?? abort(401);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function changesApprovedData(LendingRequest $lending, array $data): bool
    {
        foreach (self::APPROVED_FIELDS as $field) {
            if ((string) $lending->getAttribute($field) !== (string) $data[$field]) {
                return true;
            }
        }

        return array_any(self::APPROVED_DATES, fn (string $field): bool => ! Date::parse($lending->getAttribute($field))->equalTo(Date::parse($data[$field])));
    }

    public function save(): void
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

        $approvedDataChanged = $this->changesApprovedData($lending, $data);
        $lending->update($data);
        if ($approvedDataChanged) {
            $lending->resetApprovals($this->currentUser());
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);

        to_route('lending-view', ['id' => $this->id]);
    }
}
