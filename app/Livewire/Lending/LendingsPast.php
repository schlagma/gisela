<?php

namespace App\Livewire\Lending;

use App\Models\Group;
use App\Models\LendingRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class LendingsPast extends Component
{
    /** @var string|null */
    public $title;

    /** @var string|null */
    public $name;

    /** @var string|null */
    public $organization;

    /** @var array<int, string> */
    public $group = [];

    /** @var array<int, string> */
    public $status = [];

    /**
     * Return the authenticated user; all routes of this component require authentication.
     */
    private function currentUser(): User
    {
        return auth()->user() ?? abort(401);
    }

    public function render(): View
    {
        $this->authorize('lendings.view-managed');

        $lendingsQuery = LendingRequest::select(
            'lending_requests.id',
            'groups.title as group_name',
            'name',
            'organization',
            'project_name',
            'project_begin',
            'project_end',
            'status'
        )
            ->join('groups', 'groups.id', '=', 'lending_requests.group_id')
            ->managedBy($this->currentUser())
            ->orderBy('project_begin');

        if ($this->title != '') {
            $lendingsQuery->whereLike('lending_requests.project_name', '%'.$this->title.'%');
        }

        if ($this->name != '') {
            $lendingsQuery->whereLike('lending_requests.name', '%'.$this->name.'%');
        }

        if ($this->organization != '') {
            $lendingsQuery->whereLike('lending_requests.organization', '%'.$this->organization.'%');
        }

        if (count($this->group) > 0) {
            $lendingsQuery->where(/** @param Builder<LendingRequest> $groupQuery */ function (Builder $groupQuery): void {
                foreach ($this->group as $key => $group) {
                    if ($key === 0) {
                        $groupQuery->where('group_id', $group);
                    } else {
                        $groupQuery->orWhere('group_id', $group);
                    }
                }
            });
        }

        if (count($this->status) > 0) {
            $lendingsQuery->where(/** @param Builder<LendingRequest> $statusQuery */ function (Builder $statusQuery): void {
                foreach ($this->status as $key => $item) {
                    if ($key === 0) {
                        $statusQuery->where('status', $item);
                    } else {
                        $statusQuery->orWhere('status', $item);
                    }
                }
            });
        } else {
            $lendingsQuery->whereIn('status', ['5', '6', '7']);
        }

        $lendings = $lendingsQuery->paginate(12);

        $groups = Group::select('id', 'title')->orderBy('title')->get();

        return view('livewire.lending.lendings-past', [
            'lendings' => $lendings,
            'groups' => $groups,
        ])->title(__('lending.lendingRequestsTitle'));
    }
}
