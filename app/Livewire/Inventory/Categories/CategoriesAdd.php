<?php

namespace App\Livewire\Inventory\Categories;

use App\Models\Category;
use Flux\Flux;
use Livewire\Component;

class CategoriesAdd extends Component
{
    public $title;
    public $description;

    public function render()
    {
        return view('livewire.inventory.categories.categories-add')->title(__('inventory.addCategory'));
    }

    public function save()
    {
        $item = Category::create([
            'title' => $this->title,
            'description' => $this->description,
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.categoryAdded', ['category' => $this->title]));

        $this->redirect('/inventory/categories', navigate: true);
    }
}
