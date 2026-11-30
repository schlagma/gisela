<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class ItemsAdd extends Component
{
    use WithFileUploads;

    /** @var string|null */
    #[Validate('required')]
    public $title;

    /** @var string|null */
    public $description;

    /** @var string|null */
    public $condition;

    /** @var int|string|null */
    public $group;

    /** @var int|string|null */
    public $category;

    /** @var int|string|null */
    public $place;

    /** @var string|null */
    public $dateOfReceipt;

    /** @var string|null */
    public $dateOfRetirement;

    /** @var int|string|null */
    #[Validate('numeric')]
    public $number = 1;

    /** @var int|string|null */
    public $partOf;

    /** @var string|null */
    public $supplier;

    /** @var string|null */
    public $guaranteeUntil;

    /** @var float|string|null */
    public $acquisitionCost = 0.0;

    /** @var string|null */
    // #[Validate('regex:/[0-8](,[0-8])*/')]
    public $project;

    /** @var string|null */
    // #[Validate('regex:/[0-8](,[0-8])*/')]
    public $receipt;

    /** @var string|null */
    public $dateOfAccounting;

    /** @var bool|string|null */
    public $borrowable = false;

    /** @var string|null */
    public $nextInspection;

    public function render(): View
    {
        $this->authorize('create', Item::class);

        $items = Item::select('id', 'title')->orderBy('title')->get();
        $categories = Category::orderBy('title')->get();
        $groups = Group::orderBy('title')->get();
        $places = Place::orderBy('title')->get();

        return view('livewire.inventory.items.items-add', [
            'items' => $items,
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ])->title(__('inventory.addItem'));
    }

    public function save(): void
    {
        $this->authorize('create', Item::class);

        $this->validate();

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

        $item = Item::create([
            'title' => $this->title,
            'description' => $this->description,
            'condition' => $this->condition,
            'group' => $this->group,
            'category' => $this->category,
            'place' => $this->place,
            'date_of_receipt' => $this->dateOfReceipt,
            'date_of_retirement' => $this->dateOfRetirement,
            'number' => $this->number,
            'parent_item' => $this->partOf,
            'supplier' => $this->supplier,
            'guarantee_until' => $this->guaranteeUntil,
            'acquisition_cost' => $this->acquisitionCost,
            'project' => json_encode($projectArray),
            'receipt' => json_encode($receiptArray),
            'date_of_accounting' => $this->dateOfAccounting,
            'borrowable' => $this->borrowable,
            'next_technical_inspection' => $this->nextInspection,
        ]);

        ItemEditHistory::create([
            'item' => $item->id,
            'name' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'action' => 'create',
            'date' => now(),
        ]);

        $this->modal('add-another-item')->show();
    }

    public function closeAddAnotherItemModal(): void
    {
        $this->modal('add-another-item')->close();
    }
}
