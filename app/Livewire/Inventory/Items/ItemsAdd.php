<?php

namespace App\Livewire\Inventory\Items;

use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\ItemEditHistory;
use App\Models\Place;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Livewire\Attributes\Session;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class ItemsAdd extends Component
{
    use WithFileUploads;

    #[Validate('required')]
    public $title = null;

    public $description = null;
    public $condition = null;
    public $group;
    public $category;
    public $place;
    public $dateOfReceipt = null;
    public $dateOfRetirement = null;

    #[Validate('numeric')]
    public $number = 1;

    public $partOf = null;
    public $supplier = null;
    public $guaranteeUntil = null;
    public $acquisitionCost = 0.0;
    
    //#[Validate('regex:/[0-8](,[0-8])*/')]
    public $project = null;

    //#[Validate('regex:/[0-8](,[0-8])*/')]
    public $receipt = null;

    public $dateOfAccounting = null;
    public $borrowable = false;
    public $nextInspection = null;

    public function render()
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

    public function save()
    {
        $this->authorize('create', Item::class);

        $this->validate();

        $projectArray = [];
        if ($this->project != null && $this->project != '') {
            $projectArray = explode(',', $this->project);
            for ($i = 0; $i < count($projectArray); $i++) {
                $projectArray[$i] = trim($projectArray[$i]);
            }
        }

        $receiptArray = [];
        if ($this->receipt != null && $this->receipt != '') {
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
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'create',
            'date' => now(),
        ]);

        $this->modal('add-another-item')->show();
    }

    public function closeAddAnotherItemModal()
    {
        $this->modal('add-another-item')->close();
    }
}
