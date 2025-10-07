<?php

namespace App\Livewire\Inventory;

use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Validate;

class TechnicalInspection extends Component
{
    use WithPagination;
    
    public function render()
    {
        $items = Item::select('id', 'title', 'group', 'place', 'next_technical_inspection')
            ->whereNotNull('next_technical_inspection')
            ->orderBy('next_technical_inspection', 'asc')
            ->paginate(10);

        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();

        foreach ($items as $item) {
            foreach ($groups as $group) {
                if ($item->group == $group->id) {
                    $item->group = $group->title;
                }
            }
            foreach ($places as $place) {
                if ($item->place == $place->id) {
                    $item->place = $place->title;
                }
            }
        }

        return view('livewire.inventory.technical-inspection', [
            'items' => $items,
        ]);
    }
}
