<?php

namespace App\Livewire\Inventory\Items;

use App\Livewire\Inventory\Items\Concerns\FiltersItems;
use App\Models\Category;
use App\Models\Group;
use App\Models\Place;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ItemsRetired extends Component
{
    use FiltersItems;
    use WithPagination;

    /** @var string|null */
    #[Url]
    public $borrowable = '';

    public function render(): View
    {
        $query = DB::table('items')->where('date_of_retirement', '<=', date('Y-m-d'));

        $this->applyFilters($query);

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
}
