<?php

namespace App\Livewire\Inventory\Categories;

use App\Models\Category;
use Livewire\Component;

class CategoriesAdd extends Component
{
    public $title;
    public $description;

    public function render()
    {
        return view('livewire.inventory.categories.categories-add');
    }

    public function save()
    {
        $item = Category::create([
            'title' => $this->title,
            'description' => $this->description,
        ]);
        $this->redirect('/inventory/categories');
    }
}
