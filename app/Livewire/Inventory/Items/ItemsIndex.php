<?php

namespace App\Livewire\Inventory\Items;

use App\Livewire\Concerns\WithSorting;
use App\Livewire\Inventory\Items\Concerns\FiltersItems;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ItemsIndex extends Component
{
    use FiltersItems;
    use WithPagination;
    use WithSorting;

    /** @var string|null */
    #[Url]
    public $borrowable = 'yes';

    /** @var bool */
    public $retiredItemsExist = false;

    #[Locked]
    public ?int $itemToRetireID = null;

    #[Locked]
    public ?string $itemToRetireTitle = null;

    protected function sortableColumns(): array
    {
        return [
            'id' => 'items.id',
            'title' => 'items.title',
            'category' => 'categories.title',
            'place' => 'places.title',
            'group' => 'groups.title',
            'borrowable' => 'items.borrowable',
        ];
    }

    public function render(): View
    {
        $query = DB::table('items')->whereNull('date_of_retirement');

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
        $this->applySorting($query, 'items.id');
        $items = $query->paginate(10);

        $categories = Category::orderBy('title')->get();
        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();

        $retiredItems = DB::table('items')->where('date_of_retirement', '<', date('Y-m-d'))->paginate(1);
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

    public function addToCart(int $id): void
    {
        $itemSelected = DB::table('items')->where('id', $id)->first();
        if ($itemSelected !== null && $itemSelected->borrowable == 1) {
            $cart = session()->get('cart');
            if (! $cart) {
                $cart = [['id' => $id, 'number' => 1]];
                session()->put('cart', $cart);
                $this->dispatch('cart-updated');
                Flux::toast(variant: 'success', text: trans('inventory.itemAddedToCart'));
            } else {
                $searchResult = array_filter($cart, fn (array $subarray): bool => isset($subarray['id']) && $subarray['id'] == $id);
                if ($searchResult === []) {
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

    public function prepareRetireItem(int $id): void
    {
        $item = Item::findOrFail($id);
        $this->authorize('retire', $item);

        $this->itemToRetireID = $id;
        $this->itemToRetireTitle = $item->title;
        $this->modal('retire')->show();
    }

    public function retireItem(): void
    {
        $item = Item::findOrFail($this->itemToRetireID);
        $this->authorize('retire', $item);

        $item->update([
            'date_of_retirement' => date('Y-m-d'),
        ]);

        ItemEditHistory::create([
            'item' => $item->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'retire',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.itemRetired'));
        $this->modal('retire')->close();
    }
}
