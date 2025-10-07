<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Place;
use Illuminate\Http\Request;
use Livewire\Component;

class PlacesView extends Component
{
    public function render(Request $request)
    {
        $place = Place::where('id', $request->id)->first();
        
        $notFound = false;
        if (is_null($place)) {
            $this->notFound = true;
        }

        return view('livewire.inventory.places.places-view', [
            'place' => $place,
            'notFound' => $notFound,
        ]);
    }
}
