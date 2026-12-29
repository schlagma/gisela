<?php

namespace App\Livewire\Inventory\Categories;

use App\Models\Category;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CategoriesAdd extends Component
{
    /** @var string|null */
    public $title;

    /** @var string|null */
    public $description;

    public function render(): View
    {
        $this->authorize('categories.create');

        return view('livewire.inventory.categories.categories-add')->title(__('inventory.addCategory'));
    }

    public function save(): void
    {
        $this->authorize('categories.create');

        Category::create([
            'title' => $this->title,
            'description' => $this->description,
        ])->recordAction('created');

        Flux::toast(variant: 'success', text: trans('inventory.categoryAdded', ['category' => $this->title]));

        $this->redirect('/inventory/categories', navigate: true);
    }
}
