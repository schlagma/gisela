<?php

namespace App\Livewire\Lending;

use Illuminate\Support\Facades\DB;
use Livewire\Component;

class LendingsPast extends Component
{
    public $year;
    
    public $lendingsReturned;
    public $lendingsRejected;
    public $lendingsWithdrawn;

    public function render()
    {
        $this->lendingsReturned = DB::table('lending_requests')
            ->select(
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
            ->where('status', '5')
            ->get();

        $this->lendingsRejected = DB::table('lending_requests')
            ->select(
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
            ->where('status', '6')
            ->get();

        $this->lendingsWithdrawn = DB::table('lending_requests')
            ->select(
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
            ->where('status', '7')
            ->get();

        return view('livewire.lending.lendings-past');
    }
}
