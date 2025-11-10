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
        margin-top: 2rem;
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
        border-top: 1px solid #ddd;
        padding: .5rem .75rem;
    }

    .table tr th:first-of-type {
        padding-left: 0;
    }

    .table tr td:last-of-type {
        padding-right: 0;
    }

    .table tr:last-of-type {
        border-bottom: 1px solid #ddd;
    }

    .float-left {
        float: left;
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

    p {
        margin: 0;
        margin-bottom: .5rem;
    }

    p:last-of-type {
        margin-bottom: 0;
    }

    #footer {
        width: calc(100% - 6rem);
        position: fixed;
        bottom: 1rem;
        border-top: 1px solid #ddd;
        padding-top: .5rem;
    }

    .page-number:before {
        float: right;
        content: counter(page);
    }
</style>

<div id="footer">
    <div class="page-number"></div>
</div>

<h1>{{ __('lending.lending') }} {{ $lending->id }}</h1>

<table class="table">
    <tr>
        <th>{{ __('lending.project') }}</th>
        <td>{{ $lending->project_name }}</td>
    </tr>
    <tr>
        <th>{{ __('lending.projectPeriod') }}</th>
        <td>{{ $lending->project_begin }} &ndash; {{ $lending->project_end }}</td>
    </tr>
    <tr>
        <th>{{ __('lending.projectDescription') }}</th>
        <td>{!! $lending->project_description !!}</td>
    </tr>
</table>


<h2>{{ __('lending.contactData') }}</h2>

<table class="table">
    @if($lending->organization)
    <tr>
        <th>{{ __('lending.organization') }}</th>
        <td>{{ $lending->organization }}</td>
    </tr>
    @endif
    <tr>
        <th>{{ __('lending.name') }}</th>
        <td>{{ $lending->name }}</td>
    </tr>
    <tr>
        <th>{{ __('lending.address') }}</th>
        <td>{{ $lending->address }}</td>
    </tr>
    <tr>
        <th>{{ __('lending.emailAddress') }}</th>
        <td>{{ $lending->email }}</td>
    </tr>
    @if($lending->phone)
    <tr>
        <th>{{ __('lending.phoneNumber') }}</th>
        <td>{{ $lending->phone }}</td>
    </tr>
    @endif
</table>


<h2>{{ __('lending.pickupAndReturn') }}</h2>

<table class="table">
    <tr>
        <th>{{ __('lending.pickup') }}</th>
        <td>{{ \Carbon\Carbon::parse($lending->pickup)->format('Y-m-d H:i') }}</td>
    </tr>
    <tr>
        <th>{{ __('lending.return') }}</th>
        <td>{{ \Carbon\Carbon::parse($lending->return)->format('Y-m-d H:i') }}</td>
    </tr>
</table>


@if($lending->notes)
<h2>{{ __('lending.notes') }}</h2>
<p>{!! $lending->notes !!}</p>
@endif


<h2>{{ __('lending.items') }}</h2>

<table class="table">
    <thead>
        <tr>
            <th>{{ __('inventory.inventoryNumberShort') }}</th>
            <th>{{ __('inventory.title') }}</th>
            <th>{{ __('inventory.place') }}</th>
            <th>{{ __('inventory.number') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
        <tr>
            <td class="w-[9rem] min-w-[9rem]">{{ $item->id }}</td>
            <td class="min-w-[10rem]">{{ $item->title }}</td>
            <td class="min-w-[10rem]">{{ $item->place_title }}</td>
            <td class="min-w-[6.5rem]">{{ $item->number }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<h2>{{ __('lending.approval') }}</h2>
<table class="table">
    <tr>
        <th>AB-OK</th>
        @if ($lending->ab_ok_date)
        <td>{{ $lending->ab_name }} ({{ \Carbon\Carbon::parse($lending->ab_ok_date)->format('Y-m-d H:i:s') }})
        @else
        <td>{{ __('lending.pending') }}</td>
        @endif
    </tr>
    <tr>
        <th>HV-OK</th>
        @if ($lending->hv_ok_date)
        <td>{{ $lending->hv_name }} ({{ \Carbon\Carbon::parse($lending->hv_ok_date)->format('Y-m-d H:i:s') }})
        @else
        <td>{{ __('lending.pending') }}</td>
        @endif
    </tr>
</table>

<h2>{{ __('lending.deposit') }}</h2>
<table class="table">
    <tr>
        <th>{{ __('lending.depositAmount') }}</th>
        <td>{{ $lending->deposit }} €</td>
    </tr>
    @if ($lending->deposit > 0)
    <tr>
        <th>{{ __('lending.depositPaid') }}</th>
        @if ($lending->deposit_paid_date)
        <td>{{ $lending->deposit_paid_name }} ({{ \Carbon\Carbon::parse($lending->deposit_paid_date)->format('Y-m-d H:i:s') }})</td>
        @else
        <td>{{ __('lending.pending') }}</td>
        @endif
    </tr>
    @endif
</table>

@if ($lending->messages)
    <h2>{{ __('lending.messages') }}</h2>

    @foreach (json_decode($lending->messages) as $message)
    <div class="message">
        <div class="-mb-2"><strong>{{ $message->name }}</strong> ({{ \Carbon\Carbon::parse($message->date)->format('Y-m-d H:i:s') }}):</div>
        <div>{!! $message->text !!}</div>
    </div>
    @endforeach
@endif

<!--<hr>

<table>
    <tr>
        <td class="no-padding">
            <div class="signing-field"></div>
            <div>Ort, Datum</div>
        </td>
        <td class="no-padding">
            <div class="signing-field"></div>
            <div>StuRa</div>
        </td>
        <td class="no-padding">
            <div class="signing-field"></div>
            <div>Ausleihende Person</div>
        </td>
    </tr>
</table>-->
