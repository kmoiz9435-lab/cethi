@extends('partials.print-head')

@section('title', 'Job Order ' . $order->order_no)

@section('doc-title')
    <b>JOB ORDER</b>
    <span>{{ $order->order_no }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Customer:</span> <b>{{ $order->customer->name ?? '-' }}</b></div>
        <div><span>Order Date:</span> {{ fmt_date($order->order_date) }}</div>
        <div><span>Company:</span> {{ $order->customer->company ?? '-' }}</div>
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
