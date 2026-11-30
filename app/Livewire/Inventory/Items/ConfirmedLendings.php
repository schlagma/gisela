<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Item;
use App\Models\LendingRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ConfirmedLendings extends Component
{
    #[Locked]
    public int $id;

    public function mount(int $id): void
    {
        $this->id = $id;
    }

    public function render(): View
    {
        $item = Item::findOrFail($this->id);
        if ($item->date_of_retirement) {
            abort(404);
        }

        // Details of the lendings are only visible to those managing lendings of the item's group
        $canViewLendings = Gate::allows('viewLendings', $item);

        // Get all lendings for this item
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
            if ($canViewLendings) {
                $lendingData = [
                    'title' => $lending->project_name.' ('.__('inventory.number').': '.$lending->getAttribute('number').')',
                    'start' => $lending->pickup,
                    'end' => $lending->return,
                    'url' => config('app.url').'/lending/'.$lending->id,
                    'allDay' => true,
                ];
            } else {
                $lendingData = [
                    'title' => __('lending.lended').' ('.__('inventory.number').': '.$lending->getAttribute('number').')',
                    'start' => $lending->pickup,
                    'end' => $lending->return,
                    'allDay' => true,
                ];
            }
            $lendingsForCalendar[] = $lendingData;
        }

        return view('livewire.inventory.items.confirmed-lendings', [
            'lendings' => $lendingsForCalendar,
        ])->title(__('inventory.confirmedLendings'));
    }
}
