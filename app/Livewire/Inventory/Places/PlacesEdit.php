<?php

namespace App\Livewire\Inventory\Places;

use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PlacesEdit extends Component
{
    #[Locked]
    public int $id;

    /** @var string|null */
    public $title;

    /** @var string|null */
    public $description;

    /** @var float|string|null */
    public $latitude;

    /** @var float|string|null */
    public $longitude;

    public function mount(int $id): void
    {
        $this->authorize('places.update');

        $this->id = $id;

        // Load the form once; render() must not overwrite unsaved input
        $place = Place::findOrFail($this->id);
        $this->title = $place->title;
        $this->description = $place->description;
        if ($place->latitude != '' && $place->longitude != '') {
            $this->latitude = $place->latitude;
            $this->longitude = $place->longitude;
        } else {
            $this->latitude = 50.681370;
            $this->longitude = 10.933180;
        }
    }

    public function render(): View
    {

        return view('livewire.inventory.places.places-edit')->title(__('inventory.editPlace'));
    }

    public function save(): void
    {
        $this->authorize('places.update');

        $place = Place::findOrFail($this->id);
        $place->update([
            'title' => $this->title,
            'description' => $this->description,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ]);
        $place->recordAction('updated');

        Flux::toast(variant: 'success', text: trans('inventory.placeUpdated'));

        $this->redirect('/inventory/places/'.$this->id.'/edit', navigate: true);
    }
}
