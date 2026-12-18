@extends('partials.print-head')

@section('title', 'Transport ' . $transport->trip_no)

@section('doc-title')
    <b>TRANSPORT INVOICE</b>
    <span>{{ $transport->trip_no }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Vehicle:</span> <b>{{ $transport->vehicle->vehicle_no ?? '-' }}</b></div>
        <div><span>Trip Date:</span> {{ fmt_date($transport->trip_date) }}</div>
        <div><span>Driver:</span> {{ $transport->driver_name }} {{ $transport->driver_phone ? '(' . $transport->driver_phone . ')' : '' }}</div>
        <div><span>Status:</span> {{ status_label($transport->status) }}</div>
        <div><span>Route:</span> {{ $transport->from_location }} &rarr; {{ $transport->to_location }}</div>
        <div><span>Job Order:</span> {{ $transport->jobOrder->order_no ?? '-' }}</div>
        @if($transport->jobOrder?->customer)
            <div class="full" style="grid-column: span 2"><span>Customer:</span> {{ $transport->jobOrder->customer->name }}</div>
        @endif
    </div>

    @php
        $total = (float) $transport->fare_amount + (float) $transport->diesel_amount + (float) $transport->other_expense;
    @endphp

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>Particulars</th>
                <th class="text-end">Amount</th>
            </tr>
            </thead>
            <tbody>
            <tr><td>Fare Amount</td><td class="text-end num">{{ pkr($transport->fare_amount) }}</td></tr>
            <tr><td>Diesel Amount</td><td class="text-end num">{{ pkr($transport->diesel_amount) }}</td></tr>
            <tr><td>Other Expense</td><td class="text-end num">{{ pkr($transport->other_expense) }}</td></tr>
            </tbody>
            <tfoot>
            <tr>
                <td class="text-end">Grand Total</td>
                <td class="text-end num">{{ pkr($total) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    @if($transport->notes)
        <p style="margin-top:14px; font-size:13px"><b>Notes:</b> {{ $transport->notes }}</p>
    @endif
@endsection
