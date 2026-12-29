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

        $this->modal($this->isInUse() ? 'usage' : 'delete')->show();
    }

    /**
     * Load what still belongs to the place, which can only be deleted without it.
     */
    private function isInUse(): bool
    {
        $this->items = Item::select('id', 'title')->where('place', $this->id)->get();

        return count($this->items) > 0;
    }

    public function delete(): void
    {
        $this->authorize('places.delete');

        // It may have been assigned since the confirmation was opened
        if ($this->isInUse()) {
            $this->modal('delete')->close();
            $this->modal('usage')->show();

            return;
        }

        // Read before deleting, as Livewire loads the model on first access
        $title = $this->place->title;
        $place = Place::findOrFail($this->id);
        $place->delete();
        $place->recordAction('deleted');
        Flux::toast(variant: 'success', text: trans('inventory.placeDeleted', ['place' => $title]));
        $this->redirect('/inventory/places', navigate: true);
    }
}
