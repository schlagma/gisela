<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\Item;
use App\Models\LendingRequest;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GroupsView extends Component
{
    #[Locked]
    public int $id;

    public Group $group;

    /** @var Collection<int, Item>|array{} */
    public $items = [];

    /** @var Collection<int, LendingRequest>|array{} */
    public $lendings = [];

    public function mount(int $id): void
    {
        $this->id = $id;
    }

    public function render(): View
    {
        $this->group = Group::findOrFail($this->id);

        $roles = GroupRoles::select('role')->where('group', $this->id)->get();

        return view('livewire.inventory.groups.groups-view', [
            'roles' => $roles,
        ])->title($this->group->title);
    }

    public function checkUsage(): void
    {
        $this->authorize('groups.delete');

        $this->modal($this->isInUse() ? 'usage' : 'delete')->show();
    }

    /**
     * Load what still belongs to the group, which can only be deleted without it.
     */
    private function isInUse(): bool
    {
        $this->items = Item::select('id', 'title')->where('group', $this->id)->get();
        $this->lendings = LendingRequest::select('id', 'project_name')->where('group_id', $this->id)->get();

        return count($this->items) > 0 || count($this->lendings) > 0;
    }

    public function delete(): void
    {
        $this->authorize('groups.delete');

        // It may have been assigned since the confirmation was opened
        if ($this->isInUse()) {
            $this->modal('delete')->close();
            $this->modal('usage')->show();

            return;
        }

        // Read before deleting, as Livewire loads the model on first access
        $title = $this->group->title;
        $group = Group::findOrFail($this->id);
        $group->delete();
        $group->recordAction('deleted');
        Flux::toast(variant: 'success', text: trans('inventory.groupDeleted', ['group' => $title]));
        $this->redirect('/inventory/groups', navigate: true);
    }
}
