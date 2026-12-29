<?php

namespace App\Livewire\Inventory\Groups;

use App\Models\Group;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Validate;
use Livewire\Component;

class GroupsAdd extends Component
{
    #[Validate('required')]
    public string $title;

    /** @var string|null */
    public $description;

    /** @var string|null */
    #[Validate('required|email')]
    public $email;

    public string $locale = '';

    public function render(): View
    {
        $this->authorize('groups.create');

        return view('livewire.inventory.groups.groups-add')->title(__('inventory.addGroup'));
    }

    public function save(): void
    {
        $this->authorize('groups.create');

        $this->validate();
        $this->validate(['locale' => Rule::in(['', ...config('app.available_locales')])]);

        Group::create([
            'title' => $this->title,
            'description' => $this->description,
            'email' => $this->email,
            'locale' => $this->locale ?: null,
        ])->recordAction('created');

        Flux::toast(variant: 'success', text: trans('inventory.groupAdded', ['group' => $this->title]));

        $this->redirect('/inventory/groups', navigate: true);
    }
}
