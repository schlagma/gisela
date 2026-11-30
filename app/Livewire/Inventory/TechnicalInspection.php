<?php

namespace App\Livewire\Inventory;

use App\Models\Item;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TechnicalInspection extends Component
{
    use WithPagination;

    /** @var string|null */
    #[Url]
    public $itemID;

    /** @var string|null */
    #[Url]
    public $title;

    public function render(): View
    {
        $this->authorize('items.technical-inspection');

        $query = Item::whereNotNull('next_technical_inspection');

        if ($this->itemID != '') {
            $query->whereLike('items.id', '%'.$this->itemID.'%');
        }
        if ($this->title != '') {
            $query->whereLike('items.title', '%'.$this->title.'%');
        }

        $query->join('groups', 'groups.id', '=', 'items.group')
            ->join('places', 'places.id', '=', 'items.place')
            ->select(
                'items.id',
                'items.title',
                'items.group',
                'items.place',
                'groups.title as group_title',
                'places.title as place_title',
                'items.next_technical_inspection'
            )
            ->orderBy('items.next_technical_inspection', 'asc');

        $items = $query->paginate(10);

        return view('livewire.inventory.technical-inspection', [
            'items' => $items,
        ])->title(__('inventory.technicalInspection'));
    }
}
