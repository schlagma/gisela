<style>
    body {
        font-family: sans-serif;
        font-size: 11pt;
        padding-left: 3rem;
        padding-right: 3rem;
        padding-top: 1rem;
        padding-bottom: 1rem;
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
        width: 8rem;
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

    .float-right {
        float: right;
    }

    .text-small {
        font-size: 9pt;
    }

    .mt-4 {
        margin-top: 1rem;
    }

    .-mb-2 {
        margin-bottom: -.5rem;
    }
</style>


<h1>{{ $item->title }}</h1>

<table class="table">
    <tr>
        <th>{{ __('inventory.inventoryNumber') }}</th>
        <td>{{ $item->id }}</td>
    </tr>
    @if ($item->description)
    <tr>
        <th>{{ __('inventory.description') }}</th>
        <td>{{ $item->description }}</td>
    </tr>
    @endif
    @if ($item->condition)
    <tr>
        <th>{{ __('inventory.condition') }}</th>
        <td>{{ $item->condition }}</td>
    </tr>
    @endif
    <tr>
        <th>{{ __('inventory.category') }}</th>
        <td>{{ $item->category }}</td>
    </tr>
    <tr>
        <th>{{ __('inventory.place') }}</th>
        <td>{{ $item->place }}</td>
    </tr>
    <tr>
        <th>{{ __('inventory.group') }}</th>
        <td>{{ $item->group }}</td>
    </tr>
    <tr>
        <th>{{ __('inventory.number') }}</th>
        <td>{{ $item->number }}</td>
    </tr>
    @if ($item->date_of_receipt)
    <tr>
        <th>{{ __('inventory.dateOfReceipt') }}</th>
        <td>{{ $item->date_of_receipt }}</td>
    </tr>
    @endif
    @if ($item->date_of_retirement)
    <tr>
        <th>{{ __('inventory.dateOfRetirement') }}</th>
        <td>{{ $item->date_of_retirement }}</td>
    </tr>
    @endif
    @if ($item->date_of_accounting)
    <tr>
        <th>{{ __('inventory.dateOfAccounting') }}</th>
        <td>{{ $item->date_of_accounting }}</td>
    </tr>
    @endif
    @if ($item->acquisition_cost)
    <tr>
        <th>{{ __('inventory.acquisitionCost') }}</th>
        <td>{{ $item->acquisition_cost }} €</td>
    </tr>
    @endif
    @if (count(json_decode($item->project)) > 0)
    <tr>
        <th>{{ __('inventory.project') }}</th>
        <td>@foreach(json_decode($item->project) as $project)@if($loop->index > 0), @endif{{ $project }}@endforeach</td>
    </tr>
    @endif
    @if (count(json_decode($item->receipt)) > 0)
    <tr>
        <th>{{ __('inventory.receipt') }}</th>
        <td>@foreach(json_decode($item->receipt) as $receipt)@if($loop->index > 0), @endif{{ $receipt }}@endforeach</td>
    </tr>
    @endif
    @if ($item->supplier)
    <tr>
        <th>{{ __('inventory.supplier') }}</th>
        <td>{{ $item->supplier }}</td>
    </tr>
    @endif
    @if ($item->guarantee_until)
    <tr>
        <th>{{ __('inventory.guaranteeUntil') }}</th>
        <td>{{ $item->guarantee_until }}</td>
    </tr>
    @endif
    <tr>
        <th>{{ __('inventory.borrowable') }}</th>
        @if ($item->borrowable)
        <td>{{ __('common.yes') }}</td>
        @else
        <td>{{ __('common.no') }}</td>
        @endif
    </tr>
    @if ($item->parent_item)
    <tr>
        <th>{{ __('inventory.partOf') }}</th>
        <td>{{ $parentItem->title }} ({{ $item->parent_item }})</td>
    </tr>
    @endif
</table>

<hr class="mt-4">

<div class="float-right text-small">{{ date('Y-m-d H:i:s') }}</div>