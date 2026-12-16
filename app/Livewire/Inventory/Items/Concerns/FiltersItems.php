<?php

namespace App\Livewire\Inventory\Items\Concerns;

use Illuminate\Database\Query\Builder;
use Livewire\Attributes\Url;

trait FiltersItems
{
    /** @var string|null */
    #[Url]
    public $search = '';

    /** @var int|string|null */
    #[Url]
    public $itemID = '';

    /** @var array<int|string, int|string> */
    #[Url]
    public $category = [];

    /** @var array<int|string, int|string> */
    #[Url]
    public $group = [];

    public function updating(): void
    {
        $this->resetPage();
    }

    private function applyFilters(Builder $query): void
    {
        $search = trim((string) $this->search);
        if ($search !== '') {
            // Description and condition are stored as HTML
            $html = '%'.htmlspecialchars($search, ENT_NOQUOTES).'%';
            $query->where(fn (Builder $query): Builder => $query
                ->whereLike('items.title', '%'.$search.'%')
                ->orWhereLike('items.description', $html)
                ->orWhereLike('items.condition', $html));
        }

        if ($this->borrowable === 'yes' || $this->borrowable === 'no') {
            $query->where('items.borrowable', $this->borrowable === 'yes');
        }

        if ($this->itemID != '') {
            $query->whereLike('items.id', '%'.$this->itemID.'%');
        }

        if ($this->category !== []) {
            $query->whereIn('items.category', $this->category);
        }

        if ($this->group !== []) {
            $query->whereIn('items.group', $this->group);
        }
    }
}
