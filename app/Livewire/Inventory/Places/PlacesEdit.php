<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Place;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PlacesEdit extends Component
{
    #[Locked]
    public $id;

    public $title;
    public $description;
    public $latitude;
    public $longitude;

    public function mount($id)
    {
        $this->authorize('places.update');

        $this->id = $id;
    }

    public function render()
    {
        $place = Place::where('id', $this->id)->first();
        $this->title = $place->title;
        $this->description = $place->description;
        if ($place->latitude != '' && $place->longitude != '') {
            $this->latitude = $place->latitude;
            $this->longitude = $place->longitude;
        } else {
            $this->latitude = 50.681370;
            $this->longitude = 10.933180;
        }
        return view('livewire.inventory.places.places-edit')->title(__('inventory.editPlace'));
    }

    public function save()
    {
        $this->authorize('places.update');

        $item = Place::where('id', $this->id)->update([
            'title' => $this->title,
            'description' => $this->description,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ]);
        
        Flux::toast(variant: 'success', text: trans('inventory.placeUpdated'));
        
        $this->redirect('/inventory/places/' . $this->id . '/edit', navigate: true); 
    }
}
