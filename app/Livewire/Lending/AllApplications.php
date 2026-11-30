<?php

namespace App\Livewire\Lending;

use App\Models\LendingRequest;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AllApplications extends Component
{
    public function render()
    {
        $userGroups = json_decode(auth()->user()->groups);

        $lendingsSubmitted = LendingRequest::select(
                'lending_requests.id',
                'groups.title as group_name',
                'name',
                'organization',
                'project_name',
                'project_begin',
                'project_end',
                'status',
            )
            ->join('groups', 'groups.id', '=', 'lending_requests.group_id')
            ->join('group_roles', 'group_roles.group', '=', 'groups.id')
            ->whereIn('group_roles.role', $userGroups)
            ->where('status', '1')
            ->orderBy('project_begin')
            ->distinct()
            ->get();

        $lendingsInProcess = LendingRequest::select(
                'lending_requests.id',
                'groups.title as group_name',
                'name',
                'organization',
                'project_name',
                'project_begin',
                'project_end',
                'ab_ok_date',
                'hv_ok_date',
                'status',
            )
            ->join('groups', 'groups.id', '=', 'lending_requests.group_id')
            ->join('group_roles', 'group_roles.group', '=', 'groups.id')
            ->whereIn('group_roles.role', $userGroups)
            ->where('status', '2')
            ->orderBy('project_begin')
            ->get();

        $lendingsReady = LendingRequest::select(
                'lending_requests.id',
                'groups.title as group_name',
                'name',
                'organization',
                'project_name',
                'project_begin',
                'project_end',
                'deposit',
                'deposit_paid_date',
                'status',
            )
            ->join('groups', 'groups.id', '=', 'lending_requests.group_id')
            ->join('group_roles', 'group_roles.group', '=', 'groups.id')
            ->whereIn('group_roles.role', $userGroups)
            ->where('status', '3')
            ->orderBy('project_begin')
            ->get();

        $lendingsBorrowed = LendingRequest::select(
                'lending_requests.id',
                'groups.title as group_name',
                'name',
                'organization',
                'project_name',
                'project_begin',
                'project_end',
                'status',
            )
            ->join('groups', 'groups.id', '=', 'lending_requests.group_id')
            ->join('group_roles', 'group_roles.group', '=', 'groups.id')
            ->whereIn('group_roles.role', $userGroups)
            ->where('status', '4')
            ->orderBy('project_end')
            ->get();

        return view('livewire.lending.all-applications', [
            'lendingsSubmitted' => $lendingsSubmitted,
            'lendingsInProcess' => $lendingsInProcess,
            'lendingsReady' => $lendingsReady,
            'lendingsBorrowed' => $lendingsBorrowed,
        ])->title(__('lending.lendingRequestsTitle'));
    }
}
