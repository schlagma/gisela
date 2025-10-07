<?php

namespace App\Livewire\Inventory\Categories;

use App\Models\Category;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CategoriesIndex extends Component
{
    use WithPagination;
    
    #[Url]
    public $title = '';

    #[Url]
    public $description = '';

    public function render()
    {
        $query = Category::orderBy('title', 'asc');

        if ($this->title != '') {
            $query->where('title', 'like', '%' . $this->title . '%');
        }

        if ($this->description != '') {
            $query->where('description', 'like', '%' . $this->description . '%');
        }

        $categories = $query->paginate(10);

        return view('livewire.inventory.categories.categories-index', [
            'categories' => $categories
        ]);
    }

    public function updating()
    {
        $this->resetPage();
    }
}
