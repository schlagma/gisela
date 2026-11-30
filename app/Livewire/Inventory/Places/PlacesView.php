<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Item;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PlacesView extends Component
{
    #[Locked]
    public $id;

    public $place;

    public $items = [];

    public function mount($id)
    {
        $this->id = $id;
    }

    public function render()
    {
        $this->place = Place::where('id', $this->id)->first();
        
        if (is_null($this->place)) {
            abort(404);
        }

        return view('livewire.inventory.places.places-view')->title($this->place->title);
    }

    public function checkUsage()
    {
        $this->authorize('places.delete');
        
        $this->items = Item::select('id', 'title')->where('place', $this->id)->get();
        $place = Place::select('title')->where('id', $this->id)->first();
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete()
    {
        $this->authorize('places.delete');
        
        Place::where('id', $this->id)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.placeDeleted', ['place' => $this->place->title]));
        $this->redirect('/inventory/places', navigate: true);
    }
}
