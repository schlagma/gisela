<?php

namespace App\Livewire\Inventory;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Livewire\Component;
use Livewire\Attributes\Validate;

class MassActions extends Component
{
    #[Validate('required')]
    public $items;

    #[Validate('required')]
    public $action = '';

    public int $category;
    public int $place;
    public int $group;
    public $inspection;
    public $borrowability;
    public $retirement;

    public function render()
    {
        $this->authorize('items.mass-actions');

        $allItems = Item::select('id', 'title')->orderBy('title')->get();
        $categories = Category::orderBy('title')->get();
        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();
        return view('livewire.inventory.mass-actions', [
            'allItems' => $allItems,
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ])->title(__('inventory.massActionsTitle'));
    }

    public function save()
    {
        $this->authorize('items.mass-actions');

        $this->validate();
        
        if ($this->action == 'category') {
            $item = Item::whereIn('id', $this->items)->update([
                'category' => $this->category,
            ]);
        } elseif ($this->action == 'place') {
            $item = Item::whereIn('id', $this->items)->update([
                'place' => $this->place,
            ]);
        } elseif ($this->action == 'group') {
            $item = Item::whereIn('id', $this->items)->update([
                'group' => $this->group,
            ]);
        } elseif ($this->action == 'inspection') {
            $item = Item::whereIn('id', $this->items)->update([
                'next_technical_inspection' => $this->inspection,
            ]);
        } elseif ($this->action == 'borrowability') {
            $item = Item::whereIn('id', $this->items)->update([
                'borrowable' => $this->borrowability,
            ]);
        } elseif ($this->action == 'retirement') {
            $item = Item::whereIn('id', $this->items)->update([
                'date_of_retirement' => $this->retirement,
            ]);
        }

        foreach ($this->items as $item) {
            ItemEditHistory::create([
                'item' => $item,
                'name' => auth()->user()->name,
                'user_id' => auth()->id(),
                'action' => 'update',
                'date' => now(),
            ]);
        }

        $this->redirect('/inventory/items', navigate: true);
    }
}
