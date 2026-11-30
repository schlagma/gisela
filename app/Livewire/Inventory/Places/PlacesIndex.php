<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Item;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PlacesIndex extends Component
{
    use WithPagination;
    
    #[Url]
    public $title = '';

    #[Url]
    public $description = '';

    public $placeToDeleteID;
    public $placeToDeleteTitle = '';
    public $items = [];

    public function render()
    {
        $query = Place::orderBy('title', 'asc');
        
        if ($this->title != '') {
            $query->whereLike('title', '%' . $this->title . '%');
        }
        
        if ($this->description != '') {
            $query->whereLike('description', '%' . $this->description . '%');
        }

        $places = $query->paginate(10);
        $inUse = [];

        foreach ($places as $place) {
            $usedIn = Item::select('id')->where('place', $place->id)->get();
            if (count($usedIn) > 0) {
                $inUse[] = [$place->id => true];
            } else {
                $inUse[] = [$place->id => true];
            }
        }

        return view('livewire.inventory.places.places-index', [
            'places' => $places,
            'inUse' => $inUse,
        ])->title(__('inventory.placesTitle'));
    }

    public function updating()
    {
        $this->resetPage();
    }

    public function checkUsage($id)
    {
        $this->authorize('places.delete');
        
        $this->items = Item::select('id', 'title')->where('place', $id)->get();
        $place = Place::select('title')->where('id', $id)->first();
        $this->placeToDeleteID = $id;
        $this->placeToDeleteTitle = $place->title;
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete()
    {
        $this->authorize('places.delete');
        
        Place::where('id', $this->placeToDeleteID)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.placeDeleted', ['place' => $this->placeToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
