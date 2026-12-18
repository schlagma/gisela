<?php

namespace App\Livewire\Concerns;

use Illuminate\Contracts\Database\Query\Builder;
use Livewire\Attributes\Url;

trait WithSorting
{
    /** @var string|null */
    #[Url]
    public $sortBy = '';

    /** @var string|null */
    #[Url]
    public $sortDirection = 'asc';

    /**
     * Column keys mapped to what they order by. The first one is the default sort.
     *
     * @return array<string, string>
     */
    abstract protected function sortableColumns(): array;

    public function sort(string $column): void
    {
        if (! array_key_exists($column, $this->sortableColumns())) {
            return;
        }

        if ($this->currentSort() === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function currentSort(): string
    {
        $columns = $this->sortableColumns();

        return array_key_exists((string) $this->sortBy, $columns) ? (string) $this->sortBy : (string) array_key_first($columns);
    }

    private function applySorting(Builder $query, string $tieBreaker): void
    {
        // Both come from the URL
        if ($this->sortDirection !== 'desc') {
            $this->sortDirection = 'asc';
        }

        $query->orderBy($this->sortableColumns()[$this->currentSort()], $this->sortDirection);
        // Keeps rows with equal values from moving between pages
        $query->orderBy($tieBreaker);
    }
}
