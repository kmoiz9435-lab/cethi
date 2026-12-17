@extends('partials.print-head')

@section('title', 'Deposit ' . $deposit->deposit_no)

@section('doc-title')
    <b>SECURITY DEPOSIT RECEIPT</b>
    <span>{{ $deposit->deposit_no }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Shipping Line:</span> <b>{{ $deposit->shippingLine->name ?? '-' }}</b></div>
        <div><span>Deposit Date:</span> {{ fmt_date($deposit->deposit_date) }}</div>
        <div><span>Container No:</span> <b>{{ $deposit->container_no }}</b> {{ $deposit->container_size ? '(' . $deposit->container_size . ')' : '' }}</div>
        <div><span>Status:</span> {{ status_label($deposit->status) }}</div>
        <div><span>Customer:</span> {{ $deposit->jobOrder->customer->name ?? '-' }}</div>
        <div><span>Job Order:</span> {{ $deposit->jobOrder->order_no ?? '-' }}</div>
        <div><span>Empty Return:</span> {{ $deposit->empty_return_date ? fmt_date($deposit->empty_return_date) : '-' }}</div>
        <div><span>Refund Date:</span> {{ $deposit->refund_date ? fmt_date($deposit->refund_date) : '-' }}</div>
        @if($deposit->remarks)
            <div style="grid-column: span 2"><span>Remarks:</span> {{ $deposit->remarks }}</div>
        @endif
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>Deposit Amount</th>
                <th class="text-end">Refund Received</th>
                <th class="text-end">Outstanding</th>
                <th class="text-end">Deducted</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="strong">{{ pkr($deposit->deposit_amount) }}</td>
                <td class="text-end num">{{ pkr($deposit->refund_amount) }}</td>
                <td class="text-end num strong">{{ pkr($deposit->outstanding()) }}</td>
                <td class="text-end num">{{ pkr($deposit->deduction()) }}</td>
            </tr>
            </tbody>
        </table>
    </div>

    @if($deposit->deduction_reason)
        <p style="margin-top:14px; font-size:13px"><b>Deduction Reason:</b> {{ $deposit->deduction_reason }}</p>
    @endif

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
