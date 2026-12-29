<?php

namespace App\Livewire\Inventory\Groups;

use App\Livewire\Concerns\WithSorting;
use App\Models\Group;
use App\Models\Item;
use App\Models\LendingRequest;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class GroupsIndex extends Component
{
    use WithPagination;
    use WithSorting;

    /** @var string|null */
    #[Url]
    public $search = '';

    public ?int $groupToDeleteID = null;

    public string $groupToDeleteTitle = '';

    /** @var Collection<int, Item>|array{} */
    public $items = [];

    /** @var Collection<int, LendingRequest>|array{} */
    public $lendings = [];

    protected function sortableColumns(): array
    {
        return [
            'title' => 'title',
            'description' => 'description',
            'email' => 'email',
        ];
    }

    public function render(): View
    {
        $query = Group::query();

        $search = trim((string) $this->search);
        if ($search !== '') {
            $query->where(fn (Builder $query): Builder => $query
                ->whereLike('title', '%'.$search.'%')
                ->orWhereLike('description', '%'.$search.'%')
                ->orWhereLike('email', '%'.$search.'%'));
        }

        $this->applySorting($query, 'id');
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

        $group = Group::select('title')->findOrFail($id);
        $this->groupToDeleteID = $id;
        $this->groupToDeleteTitle = $group->title;
        $this->modal($this->isInUse($id) ? 'usage' : 'delete')->show();
    }

    /**
     * Load what still belongs to the group, which can only be deleted without it.
     */
    private function isInUse(?int $id): bool
    {
        $this->items = Item::select('id', 'title')->where('group', $id)->get();
        $this->lendings = LendingRequest::select('id', 'project_name')->where('group_id', $id)->get();

        return count($this->items) > 0 || count($this->lendings) > 0;
    }

    public function delete(): void
    {
        $this->authorize('groups.delete');

        // It may have been assigned since the confirmation was opened
        if ($this->isInUse($this->groupToDeleteID)) {
            $this->modal('delete')->close();
            $this->modal('usage')->show();

            return;
        }

        $group = Group::find($this->groupToDeleteID);
        if ($group !== null) {
            $group->delete();
            $group->recordAction('deleted');
        }
        Flux::toast(variant: 'success', text: trans('inventory.groupDeleted', ['group' => $this->groupToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
