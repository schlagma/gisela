<?php

namespace App\Livewire\Inventory\Categories;

use App\Models\Category;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CategoriesEdit extends Component
{
    #[Locked]
    public $id;

    public $title;
    public $description;

    public function mount($id)
    {
        $this->authorize('categories.update');

        $this->id = $id;
    }

    public function render()
    {
        $category = Category::where('id', $this->id)->first();
        $this->title = $category->title;
        $this->description = $category->category_description;
        return view('livewire.inventory.categories.categories-edit')->title(__('inventory.editCategory'));
    }

    public function save()
    {
        $this->authorize('categories.update');

        $item = Category::where('id', $this->id)->update([
            'title' => $this->title,
            'description' => $this->description,
        ]);
        $this->redirect('/inventory/categories', navigate: true); 
    }
}
