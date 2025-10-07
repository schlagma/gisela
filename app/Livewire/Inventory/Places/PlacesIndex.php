<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Item;
use App\Models\Place;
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

    public $ready = false;

    public function render()
    {
        $query = Place::orderBy('title', 'asc');
        
        if ($this->title != '') {
            $query->where('title', 'like', '%' . $this->title . '%');
        }
        
        if ($this->description != '') {
            $query->where('description', 'like', '%' . $this->description . '%');
        }

        $places = $query->paginate(10);
        $inUse = [];

        foreach ($places as $place) {
            $usedIn = Item::select('id')->where('category', $place->id)->get();
            if (count($usedIn) > 0) {
                array_push($inUse, [$place->id => true]);
            } else {
                array_push($inUse, [$place->id => true]);
            }
        }

        Log::info($inUse);

        if (count($places) > 0) {
            $this->ready = true;
        }

        return view('livewire.inventory.places.places-index', [
            'places' => $places,
            'inUse' => $inUse,
        ]);
    }

    public function updating()
    {
        $this->resetPage();
    }

    public function deletePlace($id)
    {
        DB::table('places')->where('id', $id)->delete();
    }
}
