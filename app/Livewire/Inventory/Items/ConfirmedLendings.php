<?php

namespace App\Livewire\Inventory\Items;

use App\Models\LendingRequest;
use Livewire\Component;

class ConfirmedLendings extends Component
{
    #[Locked]
    public $id;

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        $lendings = LendingRequest::select(
                'lending_requests.id',
                'project_name',
                'number',
                'pickup',
                'return',
            )
            ->join('lending_items', 'lending_items.lending', '=', 'lending_requests.id')
            ->where('lending_items.item', $this->id)
            ->whereIn('lending_requests.status', [3, 4, 5])
            ->get();

        $lendingsForCalendar = [];
        foreach ($lendings as $lending) {
            if (Gate::check(['admin', 'ab', 'hv', 'kv'])) {
                $lendingData = [
                    'title' => $lending->project_name . ' (' . __('inventory.number') . ': ' . $lending->number . ')',
                    'start' => $lending->pickup,
                    'end' => $lending->return,
                    'url' => config('app.url') . '/lending/' . $lending->id,
                    'allDay' => true,
                ];
            } else {
                $lendingData = [
                    'title' => __('lending.lended') . ' (' . __('inventory.number') . ': ' . $lending->number . ')',
                    'start' => $lending->pickup,
                    'end' => $lending->return,
                    'allDay' => true,
                ];
            }
            array_push($lendingsForCalendar, $lendingData);
        }

        return view('livewire.inventory.items.confirmed-lendings', [
            'lendings' => $lendingsForCalendar,
        ]);
    }
}
