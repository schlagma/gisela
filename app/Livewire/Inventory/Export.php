<?php

namespace App\Livewire\Inventory;

use App\Models\Category;
use App\Models\Group;
use App\Models\Place;
use Illuminate\Database\Query\Builder;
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
    public array $category = [];

    public bool $groupActive = false;
    public array $group = [];

    public bool $placeActive = false;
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
        ])->title(__('inventory.exportDataTitle'));
    }

    public function export($type)
    {
        $query = DB::table('items')->orderBy('items.id');
        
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
        if ($this->categoryActive && count($this->category) > 0) {
            $query->where(function (Builder $categoryQuery) {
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
            $query->where(function (Builder $groupQuery) {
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
            $query->where(function (Builder $placeQuery) {
                foreach ($this->place as $key => $place) {
                    if ($key === 0) {
                        $placeQuery->where('group', $place);
                    } else {
                        $placeQuery->orWhere('group', $place);
                    }
                }
            });
        }
        if ($this->borrowableActive) {
            if ($this->borrowable == 'yes') {
                $query->where('borrowable', true);
            } elseif ($this->borrowable == 'no') {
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
        if ($type == 'csv') {
            $filename = strtolower(__('inventory.inventory')) . '_' . date("Ymd") . date("His") . '.csv';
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
                    array_push($itemRow, $row->id);
                }
                if ($this->columnTitleActive) {
                    array_push($itemRow, $row->title);
                }
                if ($this->columnDescriptionActive) {
                    array_push($itemRow, $row->description);
                }
                if ($this->columnConditionActive) {
                    array_push($itemRow, $row->condition);
                }
                if ($this->columnNumberActive) {
                    array_push($itemRow, $row->number);
                }
                if ($this->columnPartOfActive) {
                    array_push($itemRow, $row->parent_item);
                }
                if ($this->columnGroupActive) {
                    array_push($itemRow, $row->group);
                }
                if ($this->columnCategoryActive) {
                    array_push($itemRow, $row->category);
                }
                if ($this->columnPlaceActive) {
                    array_push($itemRow, $row->place);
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
            $categories = Category::select('id', 'title')->orderBy('title')->get();
            $groups = Group::select('id', 'title')->orderBy('title')->get();
            $places = Place::select('id', 'title')->orderBy('title')->get();

            $current_category = [];
            if ($this->columnCategoryActive) {
                foreach ($this->category as $id) {
                    foreach ($categories as $category) {
                        if ($category->id == $id) {
                            array_push($current_category, $category->title);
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
                            array_push($current_group, $group->title);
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
                            array_push($current_place, $place->title);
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
                'current_category' => $current_category_string ?? '',
                'current_group' => $current_group_string ?? '',
                'current_place' => $current_place_string ?? '',
            ])->setPaper('a4', 'landscape');

            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->stream();
            }, strtolower(__('inventory.inventory')) . '_' . date("Ymd") . date("His") . '.pdf');
        }
    }
}
