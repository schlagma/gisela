<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use App\Models\Item;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class GroupsIndex extends Component
{
    use WithPagination;

    /** @var string|null */
    #[Url]
    public $title = '';

    /** @var string|null */
    #[Url]
    public $email = '';

    /** @var string|null */
    #[Url]
    public $description = '';

    public ?int $groupToDeleteID = null;

    public string $groupToDeleteTitle = '';

    /** @var Collection<int, Item>|array{} */
    public $items = [];

    public function render(): View
    {
        $query = Group::orderBy('title', 'asc');

        if ($this->title != '') {
            $query->whereLike('title', '%'.$this->title.'%');
        }

        if ($this->description != '') {
            $query->whereLike('description', '%'.$this->description.'%');
        }

        if ($this->email != '') {
            $query->whereLike('email', '%'.$this->email.'%');
        }

        $groups = $query->paginate(10);

        return view('livewire.inventory.groups.groups-index', ['groups' => $groups])->title(__('inventory.groupsTitle'));
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function checkUsage(int $id): void
    {
        $this->authorize('groups.delete');

        $this->items = Item::select('id', 'title')->where('group', $id)->get();
        $group = Group::select('title')->findOrFail($id);
        $this->groupToDeleteID = $id;
        $this->groupToDeleteTitle = $group->title;
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete(): void
    {
        $this->authorize('groups.delete');

        Group::where('id', $this->groupToDeleteID)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.groupDeleted', ['group' => $this->groupToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
