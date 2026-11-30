<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ItemsRetired extends Component
{
    use WithPagination;

    #[Url]
    public $itemID = '';
    
    #[Url]
    public $title = '';
    
    #[Url]
    public $description = '';

    #[Url]
    public $category = [];

    #[Url]
    public $group = [];

    #[Url]
    public $borrowable = '';

    public function render()
    {
        $query = DB::table('items')->where('date_of_retirement', '<=', date("Y-m-d"));
        
        if ($this->itemID != '') {
            $query->where('items.id', 'like', '%' . $this->itemID . '%');
        }
        if ($this->title != '') {
            $query->where('items.title', 'like', '%' . $this->title . '%');
        }
        if ($this->description != '') {
            $query->where('items.description', 'like', '%' . $this->description . '%');
        }
        if ($this->borrowable == 'yes') {
            $query->where('items.borrowable', true);
        } elseif ($this->borrowable == 'no') {
            $query->where('items.borrowable', false);
        }

        if (count($this->category) > 0) {
            $query->where(function (Builder $categoryQuery) {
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
            $query->where(function (Builder $groupQuery) {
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

    public function updating()
    {
        $this->resetPage();
    }
}
