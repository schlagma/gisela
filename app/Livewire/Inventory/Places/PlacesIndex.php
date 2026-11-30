<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Item;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PlacesIndex extends Component
{
    use WithPagination;

    /** @var string|null */
    #[Url]
    public $title = '';

    /** @var string|null */
    #[Url]
    public $description = '';

    public ?int $placeToDeleteID = null;

    public string $placeToDeleteTitle = '';

    /** @var Collection<int, Item>|array{} */
    public $items = [];

    public function render(): View
    {
        $query = Place::orderBy('title', 'asc');

        if ($this->title != '') {
            $query->whereLike('title', '%'.$this->title.'%');
        }

        if ($this->description != '') {
            $query->whereLike('description', '%'.$this->description.'%');
        }

        $places = $query->paginate(10);

        return view('livewire.inventory.places.places-index', [
            'places' => $places,
        ])->title(__('inventory.placesTitle'));
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function checkUsage(int $id): void
    {
        $this->authorize('places.delete');

        $this->items = Item::select('id', 'title')->where('place', $id)->get();
        $place = Place::select('title')->findOrFail($id);
        $this->placeToDeleteID = $id;
        $this->placeToDeleteTitle = $place->title;
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete(): void
    {
        $this->authorize('places.delete');

        Place::where('id', $this->placeToDeleteID)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.placeDeleted', ['place' => $this->placeToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
