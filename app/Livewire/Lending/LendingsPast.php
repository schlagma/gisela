<?php

namespace App\Livewire\Lending;

use App\Models\Group;
use App\Models\LendingRequest;
use Illuminate\Database\Query\Builder;
use Livewire\Component;

class LendingsPast extends Component
{
    public $title;
    public $name;
    public $organization;
    public $group = [];
    public $status = [];

    public function render()
    {
        $userGroups = json_decode(auth()->user()->groups);
        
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
            ->join('group_roles', 'group_roles.group', '=', 'groups.id')
            ->whereIn('group_roles.role', $userGroups)
            ->orderBy('project_begin');

        if ($this->title != '') {
            $lendingsQuery->where('lending_requests.project_name', 'like', '%' . $this->title . '%');
        }

        if ($this->name != '') {
            $lendingsQuery->where('lending_requests.name', 'like', '%' . $this->name . '%');
        }

        if ($this->organization != '') {
            $lendingsQuery->where('lending_requests.organization', 'like', '%' . $this->organization . '%');
        }

        if (count($this->group) > 0) {
            $lendingsQuery->where(function (Builder $groupQuery) {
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
            $lendingsQuery->where(function (Builder $statusQuery) {
                foreach ($this->status as $key => $item) {
                    if ($key === 0) {
                        $statusQuery->where('status', $item);
                    } else {
                        $statusQuery->orWhere('status', $item);
                    }
                }
            });
        } else {
            $lendingsQuery->where('status', '5')->orWhere('status', '6')->orWhere('status', '7');
        }

        $lendings = $lendingsQuery->distinct()->paginate(12);

        $groups = Group::select('id', 'title')->orderBy('title')->get();

        return view('livewire.lending.lendings-past', [
            'lendings' => $lendings,
            'groups' => $groups,
        ])->title(__('lending.lendingRequestsTitle'));
    }
}
