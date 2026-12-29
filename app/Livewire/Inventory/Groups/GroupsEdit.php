<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use App\Models\GroupRoles;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GroupsEdit extends Component
{
    #[Locked]
    public int $id;

    /** @var string|null */
    public $title;

    /** @var string|null */
    public $description;

    /** @var string|null */
    public $email;

    public string $locale = '';

    /** @var Collection<int, GroupRoles>|null */
    public $roles;

    public string $newRole = '';

    #[Locked]
    public ?int $roleToRemoveId = null;

    #[Locked]
    public ?string $roleToRemoveName = null;

    public function mount(int $id): void
    {
        $this->authorize('groups.update');

        $this->id = $id;

        // Load the form once; render() must not overwrite unsaved input
        $group = Group::findOrFail($this->id);
        $this->title = $group->title;
        $this->description = $group->description;
        $this->email = $group->email;
        $this->locale = $group->locale ?? '';
    }

    public function render(): View
    {
        $this->roles = GroupRoles::select('id', 'role')->where('group', $this->id)->get();

        return view('livewire.inventory.groups.groups-edit')->title(__('inventory.editGroup'));
    }

    public function save(): void
    {
        $this->authorize('groups.update');

        $this->validate(['locale' => Rule::in(['', ...config('app.available_locales')])]);

        $group = Group::findOrFail($this->id);
        $group->update([
            'title' => $this->title,
            'description' => $this->description,
            'email' => $this->email,
            'locale' => $this->locale ?: null,
        ]);
        $group->recordAction('updated');

        Flux::toast(variant: 'success', text: trans('inventory.groupUpdated'));
    }

    public function addRole(): void
    {
        $this->authorize('groups.update-roles');

        $role = GroupRoles::create([
            'group' => $this->id,
            'role' => trim($this->newRole),
        ]);
        Group::findOrFail($this->id)->recordAction('role_added', ['role' => $role->role]);

        Flux::toast(variant: 'success', text: trans('inventory.roleAdded'));
    }

    public function prepareRemoveRole(int $id): void
    {
        $this->authorize('groups.update-roles');

        $role = GroupRoles::where('group', $this->id)->findOrFail($id);
        $this->roleToRemoveId = $role->id;
        $this->roleToRemoveName = $role->role;
        $this->modal('remove-role')->show();
    }

    public function removeRole(int $id): void
    {
        $this->authorize('groups.update-roles');

        $role = GroupRoles::where('group', $this->id)->where('id', $id)->first();
        if ($role !== null) {
            $role->delete();
            Group::findOrFail($this->id)->recordAction('role_removed', ['role' => $role->role]);
        }

        Flux::toast(variant: 'success', text: trans('inventory.roleRemoved'));
        $this->modal('remove-role')->close();
    }
}
