<?php

namespace App\Livewire\Lending;

use App\Models\LendingRequest;
use Livewire\Component;

class LendingsPast extends Component
{
    public $year;
    
    public $lendingsReturned;
    public $lendingsRejected;
    public $lendingsWithdrawn;

    public function render()
    {
        $this->lendingsReturned = LendingRequest::where('status', '5')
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
            ->get();

        $this->lendingsRejected = LendingRequest::where('status', '6')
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
            ->get();

        $this->lendingsWithdrawn = LendingRequest::where('status', '7')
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
            ->get();

        return view('livewire.lending.lendings-past');
    }
}
