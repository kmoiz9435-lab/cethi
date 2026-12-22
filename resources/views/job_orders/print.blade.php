@extends('partials.print-head')

@section('title', 'Invoice ' . $order->order_no)

@section('doc-title')
    <b>INVOICE / JOB ORDER</b>
    <span>{{ $order->order_no }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Customer:</span> <b>{{ $order->customer->name ?? '-' }}</b></div>
        <div><span>Order Date:</span> {{ fmt_date($order->order_date) }}</div>
        <div><span>Company:</span> {{ $order->customer->company ?? '-' }}</div>
        <div><span>Consignee:</span> {{ $order->consignee_name ?: '-' }} @if($order->consignee_phone) ({{ $order->consignee_phone }}) @endif</div>
        <div><span>Border Agent:</span> {{ $order->border_agent ?: '-' }}</div>
        <div><span>Commodity:</span> {{ $order->commodity ?: '-' }}</div>
        <div><span>Assessment:</span> {{ pkr($order->assessable_value ?? 0) }}</div>
        <div><span>Duty:</span> {{ pkr($order->duty ?? 0) }}</div>
        <div><span>Insurance Premium:</span> {{ pkr($order->insurance ?? 0) }} @if($order->insurance_company) ({{ $order->insurance_company }}) @endif</div>
        <div><span>Delivery Date:</span> {{ $order->delivery_date ? fmt_date($order->delivery_date) : '-' }}</div>
        <div><span>Status:</span> {{ status_label($order->status) }}</div>
        <div><span>Phone:</span> {{ $order->customer->phone ?? '-' }}</div>
        <div class="full" style="grid-column: span 2"><span>Address:</span> {{ $order->customer->address ?? '-' }}</div>
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>Description</th>
                <th>Size</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Rate</th>
                <th class="text-end">Total</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>{{ $order->description }}</td>
                <td>{{ $order->size }}</td>
                <td class="text-center">{{ $order->qty }}</td>
                <td class="text-end num">{{ pkr($order->rate) }}</td>
                <td class="text-end num strong">{{ pkr($order->total_amount) }}</td>
            </tr>
            </tbody>
            <tfoot>
            <tr>
                <td colspan="4" class="text-end">Grand Total</td>
                <td class="text-end num">{{ pkr($order->total_amount) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    @if($order->notes)
        <p style="margin-top:14px; font-size:13px"><b>Notes:</b> {{ $order->notes }}</p>
    @endif

    @if($order->transports->count())
        <h3 style="margin-top:20px; font-size:14px">Transport</h3>
        <div class="table-wrap" style="margin-top:8px">
            <table class="tbl" style="border:1px solid #e2e7f0">
                <thead><tr><th>Trip No.</th><th>Vehicle</th><th>Driver</th><th>Route</th><th class="text-end">Fare</th><th class="text-end">Diesel</th><th class="text-end">Other</th></tr></thead>
                <tbody>
                @foreach($order->transports as $tr)
                    <tr>
                        <td>{{ $tr->trip_no }}</td>
                        <td>{{ $tr->vehicle->vehicle_no ?? '-' }}</td>
                        <td>{{ $tr->driver_name }}</td>
                        <td>{{ $tr->from_location }} &rarr; {{ $tr->to_location }}</td>
                        <td class="text-end num">{{ pkr($tr->fare_amount) }}</td>
                        <td class="text-end num">{{ pkr($tr->diesel_amount) }}</td>
                        <td class="text-end num">{{ pkr($tr->other_expense) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($order->portEntries->count())
        <h3 style="margin-top:20px; font-size:14px">Port Entries</h3>
        <div class="table-wrap" style="margin-top:8px">
            <table class="tbl" style="border:1px solid #e2e7f0">
                <thead><tr><th>Entry No.</th><th>Type</th><th>Container</th><th>Port</th><th>Date</th><th class="text-end">Charges</th></tr></thead>
                <tbody>
                @foreach($order->portEntries as $pe)
                    <tr>
                        <td>{{ $pe->entry_no }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $pe->entry_type)) }}</td>
                        <td>{{ $pe->container_no }}</td>
                        <td>{{ $pe->port_name }}</td>
                        <td>{{ fmt_date($pe->entry_date) }}</td>
                        <td class="text-end num">{{ pkr($pe->charges) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($order->deposits->count())
        <h3 style="margin-top:20px; font-size:14px">Security Deposits</h3>
        <div class="table-wrap" style="margin-top:8px">
            <table class="tbl" style="border:1px solid #e2e7f0">
                <thead><tr><th>Deposit No.</th><th>Container</th><th>Shipping Line</th><th class="text-end">Deposit</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($order->deposits as $dep)
                    <tr>
                        <td>{{ $dep->deposit_no }}</td>
                        <td>{{ $dep->container_no }}</td>
                        <td>{{ $dep->shippingLine->name ?? '-' }}</td>
                        <td class="text-end num">{{ pkr($dep->deposit_amount) }}</td>
                        <td>{{ status_label($dep->status) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="sign-row">
        <div>Customer Signature</div>
        <div>Prepared By</div>
        <div>Authorized Signature</div>
    </div>
@endsection
