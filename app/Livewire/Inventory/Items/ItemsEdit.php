<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ItemsEdit extends Component
{
    #[Locked]
    public int $id;

    /** @var string|null */
    #[Validate('required')]
    public $title = '';

    /** @var string|null */
    public $description = '';

    /** @var string|null */
    public $condition = '';

    /** @var int|string|null */
    #[Validate('required|integer|exists:groups,id')]
    public $group = 1;

    /** @var int|string|null */
    #[Validate('required|integer|exists:categories,id')]
    public $category = 1;

    /** @var int|string|null */
    #[Validate('required|integer|exists:places,id')]
    public $place = 1;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfReceipt = '';

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfRetirement = '';

    /** @var int|string|null */
    #[Validate('required|integer|min:1')]
    public $number = 1;

    /** @var int|string|null */
    #[Validate('nullable|integer|exists:items,id')]
    public $partOf = '';

    /** @var string|null */
    public $supplier = '';

    /** @var string|null */
    #[Validate('nullable|date')]
    public $guaranteeUntil = '';

    /** @var float|string|null */
    #[Validate('nullable|numeric|min:0')]
    public $acquisitionCost = 0.0;

    /** @var string|null */
    public $project = '';

    /** @var string|null */
    public $receipt = '';

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfAccounting = '';

    /** @var bool|string|null */
    public $borrowable = false;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $nextInspection = '';

    public function mount(int $id): void
    {
        $this->id = $id;

        $item = Item::findOrFail($id);
        $this->authorize('update', $item);

        // Load the form once; render() must not overwrite unsaved input
        $this->title = $item->title;
        $this->description = $item->description;
        $this->condition = $item->condition;
        $this->group = $item->group;
        $this->category = $item->category;
        $this->place = $item->place;
        $this->dateOfReceipt = $item->date_of_receipt;
        $this->dateOfRetirement = $item->date_of_retirement;
        $this->number = $item->number;
        $this->partOf = $item->parent_item;
        $this->supplier = $item->supplier;
        $this->guaranteeUntil = $item->guarantee_until;
        $this->acquisitionCost = $item->acquisition_cost;
        $this->project = implode(',', json_decode($item->project));
        $this->receipt = implode(',', json_decode($item->receipt));
        $this->dateOfAccounting = $item->date_of_accounting;
        $this->borrowable = $item->borrowable;
        $this->nextInspection = $item->next_technical_inspection;
    }

    public function render(): View
    {
        $item = Item::findOrFail($this->id);
        $items = Item::select('id', 'title')->orderBy('title')->get();
        $categories = Category::orderBy('title')->get();
        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();

        return view('livewire.inventory.items.items-edit', [
            'item' => $item,
            'items' => $items,
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ])->title(__('inventory.editItem'));
    }

    /**
     * Save the form, but ask first if this retires the item.
     */
    public function confirmSave(): void
    {
        $item = Item::findOrFail($this->id);
        $this->authorize('update', $item);

        if ($this->dateOfRetirement && ! $item->date_of_retirement) {
            $this->modal('retire')->show();
        } else {
            $this->save();
        }
    }

    public function save(): void
    {
        $this->authorize('update', Item::findOrFail($this->id));

        $projectArray = [];
        if ($this->project !== null && $this->project !== '') {
            $projectArray = explode(',', $this->project);
            for ($i = 0; $i < count($projectArray); $i++) {
                $projectArray[$i] = trim($projectArray[$i]);
            }
        }

        $receiptArray = [];
        if ($this->receipt !== null && $this->receipt !== '') {
            $receiptArray = explode(',', $this->receipt);
            for ($i = 0; $i < count($receiptArray); $i++) {
                $receiptArray[$i] = trim($receiptArray[$i]);
            }
        }

        Item::where('id', $this->id)->update([
            'title' => $this->title,
            'description' => $this->description,
            'condition' => $this->condition,
            'group' => $this->group,
            'category' => $this->category,
            'place' => $this->place,
            'date_of_receipt' => ($this->dateOfReceipt !== '') ? $this->dateOfReceipt : null,
            'date_of_retirement' => ($this->dateOfRetirement !== '') ? $this->dateOfRetirement : null,
            'number' => $this->number,
            'parent_item' => $this->partOf !== '' ? $this->partOf : null,
            'supplier' => $this->supplier,
            'guarantee_until' => ($this->guaranteeUntil !== '') ? $this->guaranteeUntil : null,
            'acquisition_cost' => $this->acquisitionCost !== '' ? $this->acquisitionCost : null,
            'project' => json_encode($projectArray),
            'receipt' => json_encode($receiptArray),
            'date_of_accounting' => ($this->dateOfAccounting !== '') ? $this->dateOfAccounting : null,
            'borrowable' => $this->borrowable,
            'next_technical_inspection' => ($this->nextInspection !== '') ? $this->nextInspection : null,
        ]);

        ItemEditHistory::create([
            'item' => $this->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'update',
            'date' => now(),
        ]);

        Flux::toast(variant: 'success', text: trans('inventory.itemUpdated'));
        $this->modal('retire')->close();
    }
}
