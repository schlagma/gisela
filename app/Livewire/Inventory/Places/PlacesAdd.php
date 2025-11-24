<?php

namespace App\Livewire\Inventory\Places;

use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use MatanYadaev\EloquentSpatial\Objects\Point;

class PlacesAdd extends Component
{
    public $title;
    public $description;
    public $latitude = 50.681370;
    public $longitude = 10.933180;

    public function render()
    {
        return view('livewire.inventory.places.places-add');
    }

    public function save()
    {
        $item = DB::table('places')->updateOrInsert([
            'title' => $this->title,
            'description' => $this->description,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.placeAdded', ['place' => $this->title]));

        $this->redirect('/inventory/places', navigate: true);
    }
}
