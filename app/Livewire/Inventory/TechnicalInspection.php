<?php

namespace App\Livewire\Inventory;

use App\Livewire\Concerns\WithSorting;
use App\Models\Item;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TechnicalInspection extends Component
{
    use WithPagination;
    use WithSorting;

    /** @var string|null */
    #[Url]
    public $itemID;

    /** @var string|null */
    #[Url]
    public $title;

    protected function sortableColumns(): array
    {
        return [
            'inspection' => 'items.next_technical_inspection',
            'id' => 'items.id',
            'title' => 'items.title',
            'place' => 'places.title',
            'group' => 'groups.title',
        ];
    }

    public function updating(): void
    {
        $this->resetPage();
    }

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
            );

        $this->applySorting($query, 'items.id');
        $items = $query->paginate(10);

        return view('livewire.inventory.technical-inspection', [
            'items' => $items,
        ])->title(__('inventory.technicalInspection'));
    }
}
