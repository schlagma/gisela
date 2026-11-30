<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ItemsIndex extends Component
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
    public $borrowable = 'yes';

    public $retiredItemsExist = false;

    public $itemToRetireID;
    public $itemToRetireTitle;

    public function render()
    {
        $query = DB::table('items')->whereNull('date_of_retirement');

        if ($this->itemID != '') {
            $query->whereLike('items.id', '%' . $this->itemID . '%');
        }
        if ($this->title != '') {
            $query->whereLike('items.title', '%' . $this->title . '%');
        }
        if ($this->description != '') {
            $query->whereLike('items.description', '%' . $this->description . '%');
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

        $categories = Category::orderBy('title')->get();
        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();

        $retiredItems = DB::table('items')->where('date_of_retirement', '<', date("Y-m-d"))->paginate(1);
        if (count($retiredItems) > 0) {
            $this->retiredItemsExist = true;
        }

        return view('livewire.inventory.items.items-index', [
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

    public function addToCart($id)
    {
        $itemSelected = DB::table('items')->where('id', $id)->get();
        if ($itemSelected[0]->borrowable == 1) {
            $cart = session()->get('cart');
            if (!$cart) {
                $cart = [ ['id' => $id, 'number' => 1] ];
                session()->put('cart', $cart);
                $this->dispatch('cart-updated');
                Flux::toast(variant: 'success', text: trans('inventory.itemAddedToCart'));
            } else {
                $searchResult = array_filter($cart, function($subarray) use ($id) {
                    return isset($subarray['id']) && $subarray['id'] == $id;
                });
                if (empty($searchResult)) {
                    $newCartItem = ['id' => $id, 'number' => 1];
                    $cart[] = $newCartItem;
                    session()->put('cart', $cart);
                    $this->dispatch('cart-updated');
                    Flux::toast(variant: 'success', text: trans('inventory.itemAddedToCart'));
                } else {
                    Flux::toast(variant: 'warning', text: trans('inventory.itemAlreadyInCart'));
                }
            }
        }
    }

    public function prepareRetireItem($id)
    {
        $item = Item::findOrFail($id);
        $this->authorize('retire', $item);

        $this->itemToRetireID = $id;
        $this->itemToRetireTitle = $item->title;
        $this->modal('retire')->show();
    }

    public function retireItem()
    {
        $item = Item::findOrFail($this->itemToRetireID);
        $this->authorize('retire', $item);

        $item->update([
            'date_of_retirement' => date("Y-m-d"),
        ]);

        ItemEditHistory::create([
            'item' => $item->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'retire',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.itemRetired'));
        $this->modal('retire')->close();
    }
}
