<style>
    body {
        font-family: sans-serif;
        font-size: 11pt;
        padding-left: 1rem;
        padding-right: 1rem;
        padding-top: 3rem;
        padding-bottom: 2.5rem;
        word-wrap: break-word;
        hyphens: auto;
    }

    h1 {
        margin-top: 0;
        font-size: 15pt;
    }

    h2 {
        font-size: 13pt;
        margin-top: 1.25rem;
    }
    
    hr {
        border: none;
        border-bottom: 1px solid black;
    }

    th {
        text-align: left;
        vertical-align: top;
        padding-left: 0;
    }

    .no-padding {
        padding: 0;
    }

    .signing-field {
        height: 5rem;
        width: 11.8rem;
        border-bottom: 1px solid black;
        margin-right: 1rem;
    }

    .table {
        border-collapse: collapse;
        width: 100%;
    }

    .table th,
    .table td {
        border: 1px solid black;
        padding: .25rem .5rem;
    }

    .table th {
        background-color: #dddddd;
    }

    .table .border-none {
        border: none;
    }

    .float-right {
        float: right;
    }

    .align-right {
        text-align: right;
    }

    .text-small {
        font-size: 9pt;
    }

    .text-monospace {
        font-family: monospace;
    }

    .min-w-id {
        min-width: 1.45cm;
    }

    .min-w-cost {
        min-width: 2.6cm;
    }

    .min-w-date {
        min-width: 2cm;
    }

    .mt-4 {
        margin-top: 1rem;
    }

    .mb-6 {
        margin-bottom: 1.5rem;
    }

    .-mb-2 {
        margin-bottom: -.5rem;
    }

    #footer {
        width: calc(100% - 2rem);
        position: fixed;
        bottom: 1rem;
    }

    .page-number:before {
        float: right;
        content: counter(page);
    }

    td p {
        margin: 0;
        margin-bottom: .5rem;
    }

    td p:last-of-type {
        margin-bottom: 0;
    }
</style>

<div id="footer">
    <div class="page-number"></div>
</div>

<h1>{{ __('inventory.inventory') }}</h1>
<p class="mb-6">
    {{ date('Y-m-d H:i') }}
    @if($groupActive)| {{ $current_group }}@endif
    @if($categoryActive)| {{ $current_category }}@endif
    @if($placeActive)| {{ $current_place }}@endif
</p>

@if(count($items) > 0)
<table class="table">
    <thead>
        <tr>
            @if($columnInventoryNumberActive)
                <th class="min-w-id">{{ __('inventory.inventoryNumberShort') }}</th>
            @endif
            @if($columnTitleActive)
                <th>{{ __('inventory.title') }}</th>
            @endif
            @if($columnDescriptionActive)
                <th>{{ __('inventory.description') }}</th>
            @endif
            @if($columnConditionActive)
                <th>{{ __('inventory.condition') }}</th>
            @endif
            @if($columnCategoryActive)
                <th>{{ __('inventory.category') }}</th>
            @endif
            @if($columnPlaceActive)
                <th>{{ __('inventory.place') }}</th>
            @endif
            @if($columnGroupActive)
                <th>{{ __('inventory.group') }}</th>
            @endif
            @if($columnNumberActive)
                <th>{{ __('inventory.number') }}</th>
            @endif
            @if($columnDateOfReceiptActive)
                <th class="min-w-date">{{ __('inventory.dateOfReceipt') }}</th>
            @endif
            @if($columnDateOfRetirementActive)
                <th class="min-w-date">{{ __('inventory.dateOfRetirement') }}</th>
            @endif
            @if($columnDateOfAccountingActive)
                <th class="min-w-date">{{ __('inventory.dateOfAccounting') }}</th>
            @endif
            @if($columnAcquisitionCostActive)
                <th>{{ __('inventory.acquisitionCostShort') }}</th>
            @endif
            @if($columnProjectActive)
                <th>{{ __('inventory.project') }}</th>
            @endif
            @if($columnReceiptActive)
                <th>{{ __('inventory.receipt') }}</th>
            @endif
            @if($columnSupplierActive)
                <th>{{ __('inventory.supplier') }}</th>
            @endif
            @if($columnGuaranteeUntilActive)
                <th class="min-w-date">{{ __('inventory.guaranteeUntil') }}</th>
            @endif
            @if($columnNextTechnicalInspectionActive)
                <th class="min-w-date">{{ __('inventory.nextTechnicalInspection') }}</th>
            @endif
            @if($columnBorrowableActive)
            <th>{{ __('inventory.borrowable') }}</th>
            @endif
            @if($columnPartOfActive)
            <th>{{ __('inventory.partOf') }}</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $item)
        <tr>
            @if($columnInventoryNumberActive)
                <td>{{ $item->id }}</td>
            @endif
            @if($columnTitleActive)
                <td>{{ $item->title }}</td>
            @endif
            @if($columnDescriptionActive)
                <td>{!! $item->description !!}</td>
            @endif
            @if($columnConditionActive)
                <td>{!! $item->condition !!}</td>
            @endif
            @if($columnCategoryActive)
                <td>{{ $item->category }}</td>
            @endif
            @if($columnPlaceActive)
                <td>{{ $item->place }}</td>
            @endif
            @if($columnGroupActive)
                <td>{{ $item->group }}</td>
            @endif
            @if($columnNumberActive)
                <td>{{ $item->number }}</td>
            @endif
            @if($columnDateOfReceiptActive)
                <td>{{ $item->date_of_receipt }}</td>
            @endif
            @if($columnDateOfRetirementActive)
                <td>{{ $item->date_of_retirement }}</td>
            @endif
            @if($columnDateOfAccountingActive)
                <td>{{ $item->date_of_accounting }}</td>
            @endif
            @if($columnAcquisitionCostActive)
                <td class="align-right min-w-cost">{{ number_format($item->acquisition_cost, 2, ',', ' ') }} €</td>
            @endif
            @if($columnProjectActive)
                <td>{{ implode(', ', json_decode($item->project)) }}</td>
            @endif
            @if($columnReceiptActive)
                <td>{{ implode(', ', json_decode($item->receipt)) }}</td>
            @endif
            @if($columnSupplierActive)
                <td>{{ $item->supplier ?? '' }}</td>
            @endif
            @if($columnGuaranteeUntilActive)
                <td>{{ $item->guarantee_until ? \Carbon\Carbon::parse($item->guarantee_until)->format('Y-m-d') : '' }}</td>
            @endif
            @if($columnNextTechnicalInspectionActive)
                <td>{{ $item->guarantee_until ? \Carbon\Carbon::parse($item->next_technical_inspection)->format('Y-m-d') : '' }}</td>
            @endif
            @if($columnBorrowableActive)
                <td>{{ $item->borrowable ? __('common.yes') : __('common.no') }}</td>
            @endif
            @if($columnPartOfActive)
                <td>{{ $item->parent_item }}</td>
            @endif
        </tr>
        @endforeach
        @if($columnAcquisitionCostActive)
            @php
                $acquisition_cost_total = 0;
                foreach($items as $i) {
                    $acquisition_cost_total += $i->acquisition_cost;
                }
            @endphp
            <tr>
                @if($columnInventoryNumberActive)<td class="border-none"></td>@endif
                @if($columnTitleActive)<td class="border-none"></td>@endif
                @if($columnDescriptionActive)<td class="border-none"></td>@endif
                @if($columnConditionActive)<td class="border-none"></td>@endif
                @if($columnCategoryActive)<td class="border-none"></td>@endif
                @if($columnPlaceActive)<td class="border-none"></td>@endif
                @if($columnGroupActive)<td class="border-none"></td>@endif
                @if($columnNumberActive)<td class="border-none"></td>@endif
                @if($columnDateOfReceiptActive)<td class="border-none"></td>@endif
                @if($columnDateOfRetirementActive)<td class="border-none"></td>@endif
                @if($columnDateOfAccountingActive)<td class="border-none"></td>@endif
                <td class="align-right"><b>{{ number_format($acquisition_cost_total, 2, ',', ' ') }} €</b></td>
                @if($columnProjectActive)<td class="border-none"></td>@endif
                @if($columnReceiptActive)<td class="border-none"></td>@endif
                @if($columnSupplierActive)<td class="border-none"></td>@endif
                @if($columnGuaranteeUntilActive)<td class="border-none"></td>@endif
                @if($columnBorrowableActive)<td class="border-none"></td>@endif
                @if($columnNextTechnicalInspectionActive)<td class="border-none"></td>@endif
                @if($columnPartOfActive)<td class="border-none"></td>@endif
            </tr>
        @endif
    </tbody>
</table>
@else
<p>{{ __('common.noEntriesFound') }}</p>
@endif
