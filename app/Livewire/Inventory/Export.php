<?php

namespace App\Livewire\Inventory;

use App\Models\Category;
use App\Models\Group;
use App\Models\Place;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Livewire\Component;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Export extends Component
{
    public bool $dateOfReceiptActive = false;

    public ?string $dateOfReceipt = null;

    public string $dateOfReceiptRelation = '>=';

    public bool $dateOfRetirementActive = false;

    public ?string $dateOfRetirement = null;

    public string $dateOfRetirementRelation = '>';

    public bool $notRetiredActive = true;

    public string $notRetired = 'true';

    public bool $acquisitionCostActive = false;

    public float $acquisitionCost = 410.0;

    public string $acquisitionCostRelation = '>=';

    public bool $categoryActive = false;

    /** @var array<int, string> */
    public array $category = [];

    public bool $groupActive = false;

    /** @var array<int, string> */
    public array $group = [];

    public bool $placeActive = false;

    /** @var array<int, string> */
    public array $place = [];

    public bool $borrowableActive = false;

    public string $borrowable = 'yes';

    public bool $columnInventoryNumberActive = true;

    public bool $columnTitleActive = true;

    public bool $columnDescriptionActive = true;

    public bool $columnConditionActive = false;

    public bool $columnNumberActive = true;

    public bool $columnPartOfActive = false;

    public bool $columnGroupActive = true;

    public bool $columnCategoryActive = false;

    public bool $columnPlaceActive = true;

    public bool $columnDateOfReceiptActive = false;

    public bool $columnDateOfRetirementActive = false;

    public bool $columnAcquisitionCostActive = false;

    public bool $columnProjectActive = false;

    public bool $columnReceiptActive = false;

    public bool $columnSupplierActive = false;

    public bool $columnDateOfAccountingActive = false;

    public bool $columnGuaranteeUntilActive = false;

    public bool $columnNextTechnicalInspectionActive = false;

    public bool $columnBorrowableActive = false;

    public function mount(): void
    {
        // Default the date filters once; render() must not overwrite the user's choice
        $this->dateOfReceipt = date('Y-m-d');
        $this->dateOfRetirement = date('Y-m-d');
    }

    public function render(): View
    {
        $this->authorize('items.export');

        $categories = Category::orderBy('title', 'asc')->get();
        $groups = Group::orderBy('title', 'asc')->get();
        $places = Place::orderBy('title', 'asc')->get();

        return view('livewire.inventory.export', [
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ])->title(__('inventory.exportDataTitle'));
    }

    public function export(string $type): BinaryFileResponse|StreamedResponse|null
    {
        $this->authorize('items.export');

        $query = DB::table('items')->orderBy('items.id');

        // Apply filters
        if ($this->dateOfReceiptActive) {
            $query->where('date_of_receipt', $this->dateOfReceiptRelation, $this->dateOfReceipt);
        }
        if ($this->dateOfRetirementActive) {
            $query->where('date_of_retirement', $this->dateOfRetirementRelation, $this->dateOfRetirement);
        }
        if ($this->notRetiredActive) {
            if ($this->notRetired === 'true') {
                $query->whereNull('date_of_retirement');
            } elseif ($this->notRetired === 'false') {
                $query->whereNotNull('date_of_retirement');
            }
        }
        if ($this->acquisitionCostActive) {
            $query->where('acquisition_cost', $this->acquisitionCostRelation, $this->acquisitionCost);
        }
        if ($this->categoryActive && count($this->category) > 0) {
            $query->where(function (Builder $categoryQuery): void {
                foreach ($this->category as $key => $category) {
                    if ($key === 0) {
                        $categoryQuery->where('category', $category);
                    } else {
                        $categoryQuery->orWhere('category', $category);
                    }
                }
            });
        }
        if ($this->groupActive && count($this->group) > 0) {
            $query->where(function (Builder $groupQuery): void {
                foreach ($this->group as $key => $group) {
                    if ($key === 0) {
                        $groupQuery->where('group', $group);
                    } else {
                        $groupQuery->orWhere('group', $group);
                    }
                }
            });
        }
        if ($this->placeActive && count($this->place) > 0) {
            $query->where(function (Builder $placeQuery): void {
                foreach ($this->place as $key => $place) {
                    if ($key === 0) {
                        $placeQuery->where('place', $place);
                    } else {
                        $placeQuery->orWhere('place', $place);
                    }
                }
            });
        }
        if ($this->borrowableActive) {
            if ($this->borrowable === 'yes') {
                $query->where('borrowable', true);
            } elseif ($this->borrowable === 'no') {
                $query->where('borrowable', false);
            }
        }

        $query->join('categories', 'categories.id', '=', 'items.category');
        $query->join('groups', 'groups.id', '=', 'items.group');
        $query->join('places', 'places.id', '=', 'items.place');

        $query->select(
            'items.id as id',
            'categories.title as category',
            'groups.title as group',
            'places.title as place',
        );

        // Apply column selections
        if ($this->columnTitleActive) {
            $query->addSelect('items.title');
        }
        if ($this->columnDescriptionActive) {
            $query->addSelect('items.description');
        }
        if ($this->columnConditionActive) {
            $query->addSelect('items.condition');
        }
        if ($this->columnNumberActive) {
            $query->addSelect('items.number');
        }
        if ($this->columnDateOfReceiptActive) {
            $query->addSelect('items.date_of_receipt');
        }
        if ($this->columnDateOfRetirementActive) {
            $query->addSelect('items.date_of_retirement');
        }
        if ($this->columnDateOfAccountingActive) {
            $query->addSelect('items.date_of_accounting');
        }
        if ($this->columnAcquisitionCostActive) {
            $query->addSelect('items.acquisition_cost');
        }
        if ($this->columnProjectActive) {
            $query->addSelect('items.project');
        }
        if ($this->columnReceiptActive) {
            $query->addSelect('items.receipt');
        }
        if ($this->columnSupplierActive) {
            $query->addSelect('items.supplier');
        }
        if ($this->columnGuaranteeUntilActive) {
            $query->addSelect('items.guarantee_until');
        }
        if ($this->columnNextTechnicalInspectionActive) {
            $query->addSelect('items.next_technical_inspection');
        }
        if ($this->columnBorrowableActive) {
            $query->addSelect('items.borrowable');
        }
        if ($this->columnPartOfActive) {
            $query->addSelect('items.parent_item');
        }
        $items = $query->get();

        $filename = '';
        if ($type === 'csv') {
            $filename = strtolower(__('inventory.inventory')).'_'.date('Ymd').date('His').'.csv';
            $file = fopen($filename, 'w+');
            if ($file === false) {
                throw new RuntimeException('Could not open export file '.$filename.' for writing.');
            }
            // Write the header row based on the selected columns
            $headers = [];
            if ($this->columnInventoryNumberActive) {
                $headers[] = __('inventory.inventoryNumberShort');
            }
            if ($this->columnTitleActive) {
                $headers[] = __('inventory.title');
            }
            if ($this->columnDescriptionActive) {
                $headers[] = __('inventory.description');
            }
            if ($this->columnConditionActive) {
                $headers[] = __('inventory.condition');
            }
            if ($this->columnNumberActive) {
                $headers[] = __('inventory.number');
            }
            if ($this->columnPartOfActive) {
                $headers[] = __('inventory.partOf');
            }
            if ($this->columnGroupActive) {
                $headers[] = __('inventory.group');
            }
            if ($this->columnCategoryActive) {
                $headers[] = __('inventory.category');
            }
            if ($this->columnPlaceActive) {
                $headers[] = __('inventory.place');
            }
            if ($this->columnDateOfReceiptActive) {
                $headers[] = __('inventory.dateOfReceipt');
            }
            if ($this->columnDateOfRetirementActive) {
                $headers[] = __('inventory.dateOfRetirement');
            }
            if ($this->columnAcquisitionCostActive) {
                $headers[] = __('inventory.acquisitionCost');
            }
            if ($this->columnProjectActive) {
                $headers[] = __('inventory.project');
            }
            if ($this->columnReceiptActive) {
                $headers[] = __('inventory.receipt');
            }
            if ($this->columnSupplierActive) {
                $headers[] = __('inventory.supplier');
            }
            if ($this->columnDateOfAccountingActive) {
                $headers[] = __('inventory.dateOfAccounting');
            }
            if ($this->columnGuaranteeUntilActive) {
                $headers[] = __('inventory.guaranteeUntil');
            }
            if ($this->columnNextTechnicalInspectionActive) {
                $headers[] = __('inventory.nextTechnicalInspection');
            }
            if ($this->columnBorrowableActive) {
                $headers[] = __('inventory.borrowable');
            }
            fputcsv($file, $headers, escape: '\\');
            foreach ($items as $row) {
                $itemRow = [];
                if ($this->columnInventoryNumberActive) {
                    $itemRow[] = $row->id;
                }
                if ($this->columnTitleActive) {
                    $itemRow[] = $row->title;
                }
                if ($this->columnDescriptionActive) {
                    $itemRow[] = $row->description;
                }
                if ($this->columnConditionActive) {
                    $itemRow[] = $row->condition;
                }
                if ($this->columnNumberActive) {
                    $itemRow[] = $row->number;
                }
                if ($this->columnPartOfActive) {
                    $itemRow[] = $row->parent_item;
                }
                if ($this->columnGroupActive) {
                    $itemRow[] = $row->group;
                }
                if ($this->columnCategoryActive) {
                    $itemRow[] = $row->category;
                }
                if ($this->columnPlaceActive) {
                    $itemRow[] = $row->place;
                }
                if ($this->columnDateOfReceiptActive) {
                    $itemRow[] = $row->date_of_receipt;
                }
                if ($this->columnDateOfRetirementActive) {
                    $itemRow[] = $row->date_of_retirement;
                }
                if ($this->columnAcquisitionCostActive) {
                    $acquisitionCost = '';
                    if ($row->acquisition_cost != '') {
                        $acquisitionCost = $row->acquisition_cost.' €';
                    }
                    $itemRow[] = $acquisitionCost;
                }
                if ($this->columnProjectActive) {
                    $itemRow[] = json_decode($row->project)->title ?? '';
                }
                if ($this->columnReceiptActive) {
                    $itemRow[] = json_decode($row->receipt)->title ?? '';
                }
                if ($this->columnSupplierActive) {
                    $itemRow[] = $row->supplier;
                }
                if ($this->columnDateOfAccountingActive) {
                    $itemRow[] = $row->date_of_accounting;
                }
                if ($this->columnGuaranteeUntilActive) {
                    $itemRow[] = $row->guarantee_until;
                }
                if ($this->columnNextTechnicalInspectionActive) {
                    $itemRow[] = $row->next_technical_inspection;
                }
                if ($this->columnBorrowableActive) {
                    $itemRow[] = $row->borrowable ? __('inventory.yes') : __('inventory.no');
                }
                fputcsv($file, $itemRow, escape: '\\');
            }
            fclose($file);

            // $headers = ['Content-Type' => 'text/csv'];
            // return response()->download($filename, $filename, $headers);
            return Response::download(public_path($filename))->deleteFileAfterSend(true);
        }

        if ($type === 'pdf') {
            $categories = Category::select('id', 'title')->orderBy('title')->get();
            $groups = Group::select('id', 'title')->orderBy('title')->get();
            $places = Place::select('id', 'title')->orderBy('title')->get();
            $current_category = [];
            if ($this->columnCategoryActive) {
                foreach ($this->category as $id) {
                    foreach ($categories as $category) {
                        if ($category->id == $id) {
                            $current_category[] = $category->title;
                        }
                    }
                }
            }
            $current_category_string = implode(', ', $current_category);
            $current_group = [];
            if ($this->columnGroupActive) {
                foreach ($this->group as $id) {
                    foreach ($groups as $group) {
                        if ($group->id == $id) {
                            $current_group[] = $group->title;
                        }
                    }
                }
            }
            $current_group_string = implode(', ', $current_group);
            $current_place = [];
            if ($this->columnPlaceActive) {
                foreach ($this->place as $id) {
                    foreach ($places as $place) {
                        if ($place->id == $id) {
                            $current_place[] = $place->title;
                        }
                    }
                }
            }
            $current_place_string = implode(', ', $current_place);
            $pdf = Pdf::loadView('pdfs.export', [
                'columnInventoryNumberActive' => $this->columnInventoryNumberActive,
                'columnTitleActive' => $this->columnTitleActive,
                'columnDescriptionActive' => $this->columnDescriptionActive,
                'columnConditionActive' => $this->columnConditionActive,
                'columnNumberActive' => $this->columnNumberActive,
                'columnPartOfActive' => $this->columnPartOfActive,
                'columnGroupActive' => $this->columnGroupActive,
                'columnCategoryActive' => $this->columnCategoryActive,
                'columnPlaceActive' => $this->columnPlaceActive,
                'columnDateOfReceiptActive' => $this->columnDateOfReceiptActive,
                'columnDateOfRetirementActive' => $this->columnDateOfRetirementActive,
                'columnAcquisitionCostActive' => $this->columnAcquisitionCostActive,
                'columnProjectActive' => $this->columnProjectActive,
                'columnReceiptActive' => $this->columnReceiptActive,
                'columnSupplierActive' => $this->columnSupplierActive,
                'columnDateOfAccountingActive' => $this->columnDateOfAccountingActive,
                'columnGuaranteeUntilActive' => $this->columnGuaranteeUntilActive,
                'columnNextTechnicalInspectionActive' => $this->columnNextTechnicalInspectionActive,
                'columnBorrowableActive' => $this->columnBorrowableActive,
                'groupActive' => $this->groupActive,
                'group' => $this->group,
                'categoryActive' => $this->categoryActive,
                'category' => $this->category,
                'placeActive' => $this->placeActive,
                'place' => $this->place,
                'items' => $items,
                'current_category' => $current_category_string,
                'current_group' => $current_group_string,
                'current_place' => $current_place_string,
            ])->setPaper('a4', 'landscape');

            return response()->streamDownload(function () use ($pdf): void {
                echo $pdf->stream();
            }, strtolower(__('inventory.inventory')).'_'.date('Ymd').date('His').'.pdf');
        }

        return null;
    }
}
