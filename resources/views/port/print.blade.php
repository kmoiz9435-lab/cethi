@extends('partials.print-head')

@section('title', 'Port Entry ' . $entry->entry_no)

@section('doc-title')
    <b>PORT ENTRY INVOICE</b>
    <span>{{ $entry->entry_no }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Entry Type:</span> <b>{{ ucwords(str_replace('_', ' ', $entry->entry_type)) }}</b></div>
        <div><span>Entry Date:</span> {{ fmt_date($entry->entry_date) }}</div>
        <div><span>Container No:</span> {{ $entry->container_no }}</div>
        <div><span>Port Name:</span> {{ $entry->port_name }}</div>
        <div><span>Shipping Line:</span> {{ $entry->shippingLine->name ?? '-' }}</div>
        <div><span>Job Order:</span> {{ $entry->jobOrder->order_no ?? '-' }}</div>
        @if($entry->jobOrder?->customer)
            <div class="full" style="grid-column: span 2"><span>Customer:</span> {{ $entry->jobOrder->customer->name }}</div>
        @endif
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>Description</th>
                <th>Container</th>
                <th>Port</th>
                <th class="text-end">Charges</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>{{ $entry->description ?: ucwords(str_replace('_', ' ', $entry->entry_type)) }}</td>
                <td>{{ $entry->container_no }}</td>
                <td>{{ $entry->port_name }}</td>
                <td class="text-end num strong">{{ pkr($entry->charges) }}</td>
            </tr>
            </tbody>
            <tfoot>
            <tr>
                <td colspan="3" class="text-end">Total Charges</td>
                <td class="text-end num">{{ pkr($entry->charges) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>
@endsection
