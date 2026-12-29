<?php

namespace App\Livewire\Inventory\Categories;

use App\Livewire\Concerns\WithSorting;
use App\Models\Category;
use App\Models\Item;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CategoriesIndex extends Component
{
    use WithPagination;
    use WithSorting;

    /** @var string|null */
    #[Url]
    public $search = '';

    public ?int $categoryToDeleteID = null;

    public string $categoryToDeleteTitle = '';

    /** @var Collection<int, Item>|array{} */
    public $items = [];

    protected function sortableColumns(): array
    {
        return [
            'title' => 'title',
            'description' => 'description',
        ];
    }

    public function render(): View
    {
        $query = Category::query();

        $search = trim((string) $this->search);
        if ($search !== '') {
            $query->where(fn (Builder $query): Builder => $query
                ->whereLike('title', '%'.$search.'%')
                ->orWhereLike('description', '%'.$search.'%'));
        }

        $this->applySorting($query, 'id');
        $categories = $query->paginate(10);

        return view('livewire.inventory.categories.categories-index', [
            'categories' => $categories,
        ])->title(__('inventory.categoriesTitle'));
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function checkUsage(int $id): void
    {
        $this->authorize('categories.delete');

        $category = Category::select('title')->findOrFail($id);
        $this->categoryToDeleteID = $id;
        $this->categoryToDeleteTitle = $category->title;
        $this->modal($this->isInUse($id) ? 'usage' : 'delete')->show();
    }

    /**
     * Load what still belongs to the category, which can only be deleted without it.
     */
    private function isInUse(?int $id): bool
    {
        $this->items = Item::select('id', 'title')->where('category', $id)->get();

        return count($this->items) > 0;
    }

    public function delete(): void
    {
        $this->authorize('categories.delete');

        // It may have been assigned since the confirmation was opened
        if ($this->isInUse($this->categoryToDeleteID)) {
            $this->modal('delete')->close();
            $this->modal('usage')->show();

            return;
        }

        $category = Category::find($this->categoryToDeleteID);
        if ($category !== null) {
            $category->delete();
            $category->recordAction('deleted');
        }
        Flux::toast(variant: 'success', text: trans('inventory.categoryDeleted', ['category' => $this->categoryToDeleteTitle]));
        $this->modal('delete')->close();
    }
}
