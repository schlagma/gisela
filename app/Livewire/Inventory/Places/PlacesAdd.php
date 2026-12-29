<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PlacesAdd extends Component
{
    public string $title;

    public string $description;

    public float $latitude;

    public float $longitude;

    public function mount(): void
    {
        $this->latitude = config('app.map.default_latitude');
        $this->longitude = config('app.map.default_longitude');
    }

    public function render(): View
    {
        $this->authorize('places.create');

        return view('livewire.inventory.places.places-add')->title(__('inventory.addPlace'));
    }

    public function save(): void
    {
        $this->authorize('places.create');

        $place = Place::firstOrCreate([
            'title' => $this->title,
            'description' => $this->description,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ]);
        if ($place->wasRecentlyCreated) {
            $place->recordAction('created');
        }

        Flux::toast(variant: 'success', text: trans('inventory.placeAdded', ['place' => $this->title]));

        $this->redirect('/inventory/places', navigate: true);
    }
}
