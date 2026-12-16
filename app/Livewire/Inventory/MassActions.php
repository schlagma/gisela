<?php

namespace App\Livewire\Inventory;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Validate;
use Livewire\Component;

class MassActions extends Component
{
    /** @var array<int, string> */
    #[Validate('required')]
    public $items = [];

    /** @var string|null */
    #[Validate('required')]
    public $action = '';

    public int $category;

    public int $place;

    public int $group;

    /** @var string|null */
    public $inspection;

    /** @var bool|null */
    public $borrowability;

    /** @var string|null */
    public $retirement;

    public function render(): View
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

    /**
     * Apply the action, but ask first if it retires items.
     */
    public function confirmSave(): void
    {
        $this->authorize('items.mass-actions');

        if ($this->action !== 'retirement') {
            $this->save();

            return;
        }

        $this->validate();
        $this->validate(['retirement' => 'required|date'], attributes: ['retirement' => __('inventory.dateOfRetirement')]);

        $this->modal('retire')->show();
    }

    public function save(): void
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
                'name' => auth()->user()?->name,
                'user_id' => auth()->id(),
                'action' => 'update',
                'date' => now(),
            ]);
        }

        $this->redirect('/inventory/items', navigate: true);
    }
}
