<?php

namespace App\Livewire\Inventory\Places;

use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use MatanYadaev\EloquentSpatial\Objects\Point;

class PlacesAdd extends Component
{
    public string $title;
    public string $description;
    public float $latitude;
    public float $longitude;

    public function mount()
    {
        $this->latitude = config('app.map.default_latitude');
        $this->longitude = config('app.map.default_longitude');
    }

    public function render()
    {
        $this->authorize('places.create');

        return view('livewire.inventory.places.places-add')->title(__('inventory.addPlace'));
    }

    public function save()
    {
        $this->authorize('places.create');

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
