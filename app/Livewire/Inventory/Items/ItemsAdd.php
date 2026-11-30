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
    #[Validate('required|integer|exists:groups,id')]
    public $group;

    /** @var int|string|null */
    #[Validate('required|integer|exists:categories,id')]
    public $category;

    /** @var int|string|null */
    #[Validate('required|integer|exists:places,id')]
    public $place;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfReceipt;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfRetirement;

    /** @var int|string|null */
    #[Validate('required|integer|min:1')]
    public $number = 1;

    /** @var int|string|null */
    #[Validate('nullable|integer|exists:items,id')]
    public $partOf;

    /** @var string|null */
    public $supplier;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $guaranteeUntil;

    /** @var float|string|null */
    #[Validate('nullable|numeric|min:0')]
    public $acquisitionCost = 0.0;

    /** @var string|null */
    // #[Validate('regex:/[0-8](,[0-8])*/')]
    public $project;

    /** @var string|null */
    // #[Validate('regex:/[0-8](,[0-8])*/')]
    public $receipt;

    /** @var string|null */
    #[Validate('nullable|date')]
    public $dateOfAccounting;

    /** @var bool|string|null */
    public $borrowable = false;

    /** @var string|null */
    #[Validate('nullable|date')]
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
            'date_of_receipt' => $this->dateOfReceipt !== '' ? $this->dateOfReceipt : null,
            'date_of_retirement' => $this->dateOfRetirement !== '' ? $this->dateOfRetirement : null,
            'number' => $this->number,
            'parent_item' => $this->partOf !== '' ? $this->partOf : null,
            'supplier' => $this->supplier,
            'guarantee_until' => $this->guaranteeUntil !== '' ? $this->guaranteeUntil : null,
            'acquisition_cost' => $this->acquisitionCost !== '' ? $this->acquisitionCost : null,
            'project' => json_encode($projectArray),
            'receipt' => json_encode($receiptArray),
            'date_of_accounting' => $this->dateOfAccounting !== '' ? $this->dateOfAccounting : null,
            'borrowable' => $this->borrowable,
            'next_technical_inspection' => $this->nextInspection !== '' ? $this->nextInspection : null,
            'image' => json_encode([]),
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
