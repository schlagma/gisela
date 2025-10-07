<?php

namespace App\Livewire\Lending;

use App\Models\LendingRequest;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class MyApplications extends Component
{
    use WithPagination;

    public function render()
    {
        $groups = DB::table('groups')->get();
        
        $lendingsCurrent = LendingRequest::select(
                'lending_requests.id',
                'groups.title as group_name',
                'name',
                'organization',
                'project_name',
                'project_begin',
                'project_end',
                'ab_ok_date',
                'hv_ok_date',
                'deposit',
                'deposit_paid_date',
                'status'
            )
            ->join('groups', 'groups.id', '=', 'lending_requests.group_id')
            ->where('username', auth()->user()->username)
            ->whereIn('status', ['1', '2', '3', '4'])
            ->orderBy('project_begin', 'asc')
            ->get();

        $lendingsPast = LendingRequest::select(
                'lending_requests.id',
                'groups.title as group_name',
                'name',
                'organization',
                'project_name',
                'project_begin',
                'project_end',
                'ab_ok_date',
                'hv_ok_date',
                'deposit',
                'deposit_paid_date',
                'status'
            )
            ->join('groups', 'groups.id', '=', 'lending_requests.group_id')
            ->where('username', auth()->user()->username)
            ->whereIn('status', ['5', '6', '7'])
            ->orderBy('project_begin', 'asc')
            ->paginate(12);

        return view('livewire.lending.my-applications',
            [
                'lendingsCurrent' => $lendingsCurrent,
                'lendingsPast' => $lendingsPast,
            ]
        );
    }
}
