<?php

namespace App\Livewire\Lending;

use App\Models\LendingRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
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
        'pickup_notes',
        'return_notes',
        'notes',
    ];

    private const array APPROVED_DATES = ['project_begin', 'project_end', 'pickup', 'return'];

    #[Locked]
    public int $id;

    /** @var string|null */
    public $projectName;

    /**
     * Begin and end of the event, as sent by the range picker.
     *
     * @var array{start?: string, end?: string}|null
     */
    #[Validate([
        'projectPeriod.start' => 'required|date',
        'projectPeriod.end' => 'required|date|after_or_equal:projectPeriod.start',
    ])]
    public $projectPeriod;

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

    /**
     * Pickup and return, as sent by the range picker.
     *
     * @var array{start?: string, end?: string}|null
     */
    #[Validate([
        'lendingPeriod.start' => 'required|date',
        'lendingPeriod.end' => 'required|date|after:lendingPeriod.start',
    ])]
    public $lendingPeriod;

    /** @var string|null */
    public $pickupNotes;

    /** @var string|null */
    public $returnNotes;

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
        $this->projectPeriod = [
            'start' => Date::parse($lending->project_begin)->format('Y-m-d'),
            'end' => Date::parse($lending->project_end)->format('Y-m-d'),
        ];
        $this->organization = $lending->organization;
        $this->name = $lending->name;
        $this->userId = $lending->user_id;
        $this->address = $lending->address;
        $this->email = $lending->email;
        $this->phoneNumber = $lending->phone;
        $this->lendingPeriod = [
            'start' => Date::parse($lending->pickup)->format('Y-m-d\TH:i'),
            'end' => Date::parse($lending->return)->format('Y-m-d\TH:i'),
        ];
        $this->pickupNotes = $lending->pickup_notes;
        $this->returnNotes = $lending->return_notes;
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

    /**
     * Livewire does not check the nested rules when a range picker sets the whole period.
     */
    public function updatedProjectPeriod(): void
    {
        $this->validateOnly('projectPeriod.start');
        $this->validateOnly('projectPeriod.end');
    }

    public function updatedLendingPeriod(): void
    {
        $this->validateOnly('lendingPeriod.start');
        $this->validateOnly('lendingPeriod.end');
    }

    public function save(): void
    {
        $lending = $this->authorizeAccess();
        $this->validate();

        $data = [
            'project_name' => $this->projectName,
            'project_description' => $this->projectDescription,
            'project_begin' => $this->projectPeriod['start'] ?? null,
            'project_end' => $this->projectPeriod['end'] ?? null,
            'organization' => $this->organization,
            'name' => $this->name,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phoneNumber,
            'pickup' => $this->lendingPeriod['start'] ?? null,
            'pickup_notes' => $this->pickupNotes,
            'return' => $this->lendingPeriod['end'] ?? null,
            'return_notes' => $this->returnNotes,
            'notes' => $this->notes,
        ];

        // Only admins may assign the lending request to another user
        if (Gate::allows('assignUser', $lending)) {
            $data['user_id'] = User::findOrFail($this->userId)->id;
        }

        // The same point in time in another format is no change
        foreach (self::APPROVED_DATES as $field) {
            if ($data[$field] !== null && Date::parse($lending->getAttribute($field))->equalTo(Date::parse($data[$field]))) {
                $data[$field] = $lending->getAttribute($field);
            }
        }

        $approvedDataChanged = $this->changesApprovedData($lending, $data);
        $lending->update($data);
        $lending->recordAction('updated');
        if ($approvedDataChanged) {
            $lending->resetApprovals($this->currentUser());
        }

        to_route('lending-view', ['id' => $this->id]);
    }
}
