<?php

namespace App\Livewire\Inventory\Categories;

use App\Models\Category;
use App\Models\Item;
use Flux\Flux;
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

    public $categoryToDeleteID;
    public $categoryToDeleteTitle = '';
    public $items = [];

    public function render()
    {
        $query = Category::orderBy('title', 'asc');

        if ($this->title != '') {
            $query->whereLike('title', '%' . $this->title . '%');
        }

        if ($this->description != '') {
            $query->whereLike('description', '%' . $this->description . '%');
        }

        $categories = $query->paginate(10);

        return view('livewire.inventory.categories.categories-index', [
            'categories' => $categories
        ])->title(__('inventory.categoriesTitle'));
    }

    public function updating()
    {
        $this->resetPage();
    }

    public function checkUsage($id)
    {
        $this->authorize('categories.delete');

        $this->items = Item::select('id', 'title')->where('category', $id)->get();
        $category = Category::select('title')->where('id', $id)->first();
        $this->categoryToDeleteID = $id;
        $this->categoryToDeleteTitle = $category->title;
        if (count($this->items) === 0) {
            $this->modal('delete')->show();
        } else {
            $this->modal('usage')->show();
        }
    }

    public function delete()
    {
        $this->authorize('categories.delete');
        
        Category::where('id', $this->categoryToDeleteID)->delete();
        Flux::toast(variant: 'success', text: trans('inventory.categoryDeleted', ['category' => $this->categoryToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
