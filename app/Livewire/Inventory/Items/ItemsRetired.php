<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Category;
use App\Models\Group;
use App\Models\Place;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ItemsRetired extends Component
{
    use WithPagination;

    /** @var int|string|null */
    #[Url]
    public $itemID = '';

    /** @var string|null */
    #[Url]
    public $title = '';

    /** @var string|null */
    #[Url]
    public $description = '';

    /** @var array<int|string, int|string> */
    #[Url]
    public $category = [];

    /** @var array<int|string, int|string> */
    #[Url]
    public $group = [];

    /** @var string|null */
    #[Url]
    public $borrowable = '';

    public function render(): View
    {
        $query = DB::table('items')->where('date_of_retirement', '<=', date('Y-m-d'));

        if ($this->itemID != '') {
            $query->whereLike('items.id', '%'.$this->itemID.'%');
        }
        if ($this->title != '') {
            $query->whereLike('items.title', '%'.$this->title.'%');
        }
        if ($this->description != '') {
            $query->whereLike('items.description', '%'.$this->description.'%');
        }
        if ($this->borrowable == 'yes') {
            $query->where('items.borrowable', true);
        } elseif ($this->borrowable == 'no') {
            $query->where('items.borrowable', false);
        }

        if (count($this->category) > 0) {
            $query->where(function (Builder $categoryQuery): void {
                foreach ($this->category as $key => $category) {
                    if ($key === 0) {
                        $categoryQuery->where('category', $category);
                    } else {
                        $categoryQuery->orWhere('category', $category);
                    }
                }
            });
        }
        if (count($this->group) > 0) {
            $query->where(function (Builder $groupQuery): void {
                foreach ($this->group as $key => $group) {
                    if ($key === 0) {
                        $groupQuery->where('group', $group);
                    } else {
                        $groupQuery->orWhere('group', $group);
                    }
                }
            });
        }

        $query->join('categories', 'categories.id', '=', 'items.category');
        $query->join('groups', 'groups.id', '=', 'items.group');
        $query->join('places', 'places.id', '=', 'items.place');
        $query->select(
            'items.id',
            'items.title',
            'categories.title as category',
            'groups.title as group',
            'places.title as place',
            'items.borrowable',
        );
        $items = $query->paginate(10);

        $categories = Category::get();
        $groups = Group::get();
        $places = Place::get();

        return view('livewire.inventory.items.items-retired', [
            'items' => $items,
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ])->title(__('inventory.inventoryTitle'));
    }

    public function updating(): void
    {
        $this->resetPage();
    }
}
