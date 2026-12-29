<?php

namespace App\Livewire\Inventory\Places;

use App\Livewire\Concerns\WithSorting;
use App\Models\Item;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PlacesIndex extends Component
{
    use WithPagination;
    use WithSorting;

    /** @var string|null */
    #[Url]
    public $search = '';

    public ?int $placeToDeleteID = null;

    public string $placeToDeleteTitle = '';

    /** @var Collection<int, Item>|array{} */
    public $items = [];

    protected function sortableColumns(): array
    {
        return [
            'title' => 'title',
            'description' => 'description',
        ];
    }

    public function render(): View
    {
        $query = Place::query();

        $search = trim((string) $this->search);
        if ($search !== '') {
            $query->where(fn (Builder $query): Builder => $query
                ->whereLike('title', '%'.$search.'%')
                ->orWhereLike('description', '%'.$search.'%'));
        }

        $this->applySorting($query, 'id');
        $places = $query->paginate(10);

        return view('livewire.inventory.places.places-index', [
            'places' => $places,
        ])->title(__('inventory.placesTitle'));
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function checkUsage(int $id): void
    {
        $this->authorize('places.delete');

        $place = Place::select('title')->findOrFail($id);
        $this->placeToDeleteID = $id;
        $this->placeToDeleteTitle = $place->title;
        $this->modal($this->isInUse($id) ? 'usage' : 'delete')->show();
    }

    /**
     * Load what still belongs to the place, which can only be deleted without it.
     */
    private function isInUse(?int $id): bool
    {
        $this->items = Item::select('id', 'title')->where('place', $id)->get();

        return count($this->items) > 0;
    }

    public function delete(): void
    {
        $this->authorize('places.delete');

        // It may have been assigned since the confirmation was opened
        if ($this->isInUse($this->placeToDeleteID)) {
            $this->modal('delete')->close();
            $this->modal('usage')->show();

            return;
        }

        $place = Place::find($this->placeToDeleteID);
        if ($place !== null) {
            $place->delete();
            $place->recordAction('deleted');
        }
        Flux::toast(variant: 'success', text: trans('inventory.placeDeleted', ['place' => $this->placeToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
