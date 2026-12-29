<?php

namespace App\Livewire\Inventory\Categories;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CategoriesEdit extends Component
{
    #[Locked]
    public int $id;

    /** @var string|null */
    public $title;

    /** @var string|null */
    public $description;

    public function mount(int $id): void
    {
        $this->authorize('categories.update');

        $this->id = $id;

        // Load the form once; render() must not overwrite unsaved input
        $category = Category::findOrFail($this->id);
        $this->title = $category->title;
        $this->description = $category->description;
    }

    public function render(): View
    {

        return view('livewire.inventory.categories.categories-edit')->title(__('inventory.editCategory'));
    }

    public function save(): void
    {
        $this->authorize('categories.update');

        $category = Category::findOrFail($this->id);
        $category->update([
            'title' => $this->title,
            'description' => $this->description,
        ]);
        $category->recordAction('updated');
        $this->redirect('/inventory/categories', navigate: true);
    }
}
