<?php

namespace App\Livewire\Inventory;

use App\Models\Category;
use App\Models\Group;
use App\Models\Place;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Livewire\Component;
use Barryvdh\DomPDF\Facade\Pdf;

class Export extends Component
{
    public bool $dateOfReceiptActive = false;
    public ?string $dateOfReceipt;
    public string $dateOfReceiptRelation = '>=';

    public bool $dateOfRetirementActive = false;
    public ?string $dateOfRetirement;
    public string $dateOfRetirementRelation = '>';

    public bool $notRetiredActive = true;
    public string $notRetired = 'true';

    public bool $acquisitionCostActive = false;
    public float $acquisitionCost = 410.0;
    public string $acquisitionCostRelation = '>=';

    public bool $categoryActive = false;
    public ?int $category;

    public bool $groupActive = false;
    public ?int $group;

    public bool $placeActive = false;
    public ?int $place;

    public bool $borrowableActive = false;
    public string $borrowable = 'yes';

    public bool $columnInventoryNumberActive = true;
    public bool $columnTitleActive = true;
    public bool $columnDescriptionActive = true;
    public bool $columnConditionActive = false;
    public bool $columnNumberActive = true;
    public bool $columnPartOfActive = false;
    public bool $columnGroupActive = true;
    public bool $columnCategoryActive = true;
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

    public function render()
    {
        $categories = Category::orderBy('title', 'asc')->get();
        $groups = Group::orderBy('title', 'asc')->get();
        $places = Place::orderBy('title', 'asc')->get();

        $this->dateOfReceipt = date('Y-m-d');
        $this->dateOfRetirement = date('Y-m-d');

        return view('livewire.inventory.export', [
            'categories' => $categories,
            'groups' => $groups,
            'places' => $places,
        ]);
    }

    public function export($type)
    {
        $query = DB::table('items')->select('item_id');

        // Apply column selections
        if ($this->columnTitleActive) {
            $query->addSelect('item_title');
        }
        if ($this->columnDescriptionActive) {
            $query->addSelect('item_description');
        }
        if ($this->columnConditionActive) { 
            $query->addSelect('item_condition');
        }
        if ($this->columnNumberActive) {
            $query->addSelect('item_number');
        }
        if ($this->columnPartOfActive) {
            $query->addSelect('parent_item');
        }
        if ($this->columnGroupActive) {
            $query->addSelect('item_group');
        }
        if ($this->columnCategoryActive) {
            $query->addSelect('item_category');
        }
        if ($this->columnPlaceActive) {
            $query->addSelect('item_place');
        }
        if ($this->columnDateOfReceiptActive) {
            $query->addSelect('date_of_receipt');
        }
        if ($this->columnDateOfRetirementActive) {
            $query->addSelect('date_of_retirement');
        }
        if ($this->columnAcquisitionCostActive) {
            $query->addSelect('acquisition_cost');
        }
        if ($this->columnProjectActive) {
            $query->addSelect('project');
        }
        if ($this->columnReceiptActive) {
            $query->addSelect('receipt');
        }
        if ($this->columnSupplierActive) {
            $query->addSelect('supplier');
        }
        if ($this->columnDateOfAccountingActive) {
            $query->addSelect('date_of_accounting');
        }
        if ($this->columnGuaranteeUntilActive) {
            $query->addSelect('guarantee_until');
        }
        if ($this->columnNextTechnicalInspectionActive) {
            $query->addSelect('next_technical_inspection');
        }
        if ($this->columnBorrowableActive) {
            $query->addSelect('borrowable');
        }

        // Apply filters
        if ($this->dateOfReceiptActive) {
            $query->where('date_of_receipt', $this->dateOfReceiptRelation, $this->dateOfReceipt);
        }
        if ($this->dateOfRetirementActive) {
            $query->where('date_of_retirement', $this->dateOfRetirementRelation, $this->dateOfRetirement);
        }
        if ($this->notRetiredActive) {
            if ($this->notRetired = 'true') {
                $query->whereNull('date_of_retirement');
            } elseif ($this->notRetired = 'false') {
                $query->whereNotNull('date_of_retirement');
            }
        }
        if ($this->acquisitionCostActive) {
            $query->where('acquisition_cost', $this->acquisitionCostRelation, $this->acquisitionCost);
        }
        if ($this->categoryActive) {
            $query->where('item_category', $this->category);
        }
        if ($this->groupActive) {
            $query->where('item_group', $this->group);
        }
        if ($this->placeActive) {
            $query->where('item_place', $this->place);
        }
        if ($this->borrowableActive) {
            if ($this->borrowable == 'yes') {
                $query->where('borrowable', true);
            } elseif ($this->borrowable == 'no') {
                $query->where('borrowable', false);
            }
        }
        $items = $query->orderBy('item_id', 'asc')->get();

        $categories = DB::table('categories')->get();
        $groups = DB::table('groups')->get();
        $places = DB::table('places')->get();
        foreach ($items as $item) {
            if ($this->columnCategoryActive) {
                foreach ($categories as $category) {
                    if ($item->item_category == $category->id) {
                        $item->item_category = $category->title;
                    }
                }
            }
            if ($this->columnGroupActive) {
                foreach ($groups as $group) {
                    if ($item->item_group == $group->id) {
                        $item->item_group = $group->title;
                    }
                }
            }
            if ($this->columnPlaceActive) {
                foreach ($places as $place) {
                    if ($item->item_place == $place->id) {
                        $item->item_place = $place->title;
                    }
                }
            }
        }

        $filename = '';
        if ($type == 'csv') {
            $filename = 'gisela_' . date("Ymd") . date("His") . '.csv';
            $file = fopen($filename, 'w+');
        }

        if ($type == 'csv') {
            // Write the header row based on the selected columns
            $headers = [];
            if ($this->columnInventoryNumberActive) {
                array_push($headers, __('inventory.inventoryNumberShort'));
            }
            if ($this->columnTitleActive) {
                array_push($headers, __('inventory.title'));
            }
            if ($this->columnDescriptionActive) {
                array_push($headers, __('inventory.description'));
            }
            if ($this->columnConditionActive) {
                array_push($headers, __('inventory.condition'));
            }
            if ($this->columnNumberActive) {
                array_push($headers, __('inventory.number'));
            }
            if ($this->columnPartOfActive) {
                array_push($headers, __('inventory.partOf'));
            }
            if ($this->columnGroupActive) {
                array_push($headers, __('inventory.group'));
            }
            if ($this->columnCategoryActive) {
                array_push($headers, __('inventory.category'));
            }
            if ($this->columnPlaceActive) {
                array_push($headers, __('inventory.place'));
            }
            if ($this->columnDateOfReceiptActive) {
                array_push($headers, __('inventory.dateOfReceipt'));
            }
            if ($this->columnDateOfRetirementActive) {
                array_push($headers, __('inventory.dateOfRetirement'));
            }
            if ($this->columnAcquisitionCostActive) {
                array_push($headers, __('inventory.acquisitionCost'));
            }
            if ($this->columnProjectActive) {
                array_push($headers, __('inventory.project'));
            }
            if ($this->columnReceiptActive) {
                array_push($headers, __('inventory.receipt'));
            }
            if ($this->columnSupplierActive) {
                array_push($headers, __('inventory.supplier'));
            }
            if ($this->columnDateOfAccountingActive) {
                array_push($headers, __('inventory.dateOfAccounting'));
            }
            if ($this->columnGuaranteeUntilActive) {
                array_push($headers, __('inventory.guaranteeUntil'));
            }
            if ($this->columnNextTechnicalInspectionActive) {
                array_push($headers, __('inventory.nextTechnicalInspection'));
            }
            if ($this->columnBorrowableActive) {
                array_push($headers, __('inventory.borrowable'));
            }
            fputcsv($file, $headers);

            foreach ($items as $row) {
                $itemRow = [];
                if ($this->columnInventoryNumberActive) {
                    array_push($itemRow, $row->item_id);
                }
                if ($this->columnTitleActive) {
                    array_push($itemRow, $row->item_title);
                }
                if ($this->columnDescriptionActive) {
                    array_push($itemRow, $row->item_description);
                }
                if ($this->columnConditionActive) {
                    array_push($itemRow, $row->item_condition);
                }
                if ($this->columnNumberActive) {
                    array_push($itemRow, $row->item_number);
                }
                if ($this->columnPartOfActive) {
                    array_push($itemRow, $row->parent_item);
                }
                if ($this->columnGroupActive) {
                    array_push($itemRow, $row->item_group);
                }
                if ($this->columnCategoryActive) {
                    array_push($itemRow, $row->item_category);
                }
                if ($this->columnPlaceActive) {
                    array_push($itemRow, $row->item_place);
                }
                if ($this->columnDateOfReceiptActive) {
                    array_push($itemRow, $row->date_of_receipt);
                }
                if ($this->columnDateOfRetirementActive) {
                    array_push($itemRow, $row->date_of_retirement);
                }
                if ($this->columnAcquisitionCostActive) {
                    $acquisitionCost = '';
                    if ($row->acquisition_cost != '') {
                        $acquisitionCost = $row->acquisition_cost . ' €';
                    }
                    array_push($itemRow, $acquisitionCost);
                }
                if ($this->columnProjectActive) {
                    array_push($itemRow, json_decode($row->project)->title ?? '');
                }
                if ($this->columnReceiptActive) {
                    array_push($itemRow, json_decode($row->receipt)->title ?? '');
                }
                if ($this->columnSupplierActive) {
                    array_push($itemRow, $row->supplier);
                }
                if ($this->columnDateOfAccountingActive) {
                    array_push($itemRow, $row->date_of_accounting);
                }
                if ($this->columnGuaranteeUntilActive) {
                    array_push($itemRow, $row->guarantee_until);
                }
                if ($this->columnNextTechnicalInspectionActive) {
                    array_push($itemRow, $row->next_technical_inspection);
                }
                if ($this->columnBorrowableActive) {
                    array_push($itemRow, $row->borrowable ? __('inventory.yes') : __('inventory.no'));
                }
                fputcsv($file, $itemRow);
            }
            fclose($file);
            //$headers = ['Content-Type' => 'text/csv'];
            //return response()->download($filename, $filename, $headers);
            return Response::download(public_path($filename))->deleteFileAfterSend(true);
        } elseif ($type == 'pdf') {
            if ($this->columnCategoryActive) {
                foreach ($categories as $category) {
                    if ($this->category == $category->id) {
                        $current_category = $category->title;
                    }
                }
            }
            if ($this->columnGroupActive) {
                foreach ($groups as $group) {
                    if ($this->group == $group->id) {
                        $current_group = $group->title;
                    }
                }
            }
            if ($this->columnPlaceActive) {
                foreach ($places as $place) {
                    if ($this->place == $place->id) {
                        $current_place = $place->title;
                    }
                }
            }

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
                'current_category' => $current_category ?? '',
                'current_group' => $current_group ?? '',
                'current_place' => $current_place ?? '',
            ])->setPaper('a4', 'landscape');

            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->stream();
            }, 'gisela_' . date("Ymd") . date("His") . '.pdf');
        }
    }
}
