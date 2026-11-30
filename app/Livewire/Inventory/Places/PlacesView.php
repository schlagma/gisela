<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Item;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PlacesView extends Component
{
    #[Locked]
    public int $id;

    public Place $place;

    /** @var Collection<int, Item>|array{} */
    public $items = [];

    public function mount(int $id): void
    {
        $this->id = $id;
    }

    public function render(): View
    {
        $this->place = Place::findOrFail($this->id);

        return view('livewire.inventory.places.places-view')->title($this->place->title);
    }

    public function checkUsage(): void
    {
        $this->authorize('places.delete');

        $this->items = Item::select('id', 'title')->where('place', $this->id)->get();
        Place::select('title')->where('id', $this->id)->first();
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete(): void
    {
        $this->authorize('places.delete');

        Place::where('id', $this->id)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.placeDeleted', ['place' => $this->place->title]));
        $this->redirect('/inventory/places', navigate: true);
    }
}
