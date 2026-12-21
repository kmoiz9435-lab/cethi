@extends('partials.print-head')

@section('title', 'Expense ' . $expense->expense_no)

@section('doc-title')
    <b>EXPENSE VOUCHER</b>
    <span>{{ $expense->expense_no }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Expense No:</span> <b>{{ $expense->expense_no }}</b></div>
        <div><span>Date:</span> {{ fmt_date($expense->expense_date) }}</div>
        <div><span>Category:</span> <b>{{ $expense->category }}</b></div>
        <div><span>Payment Method:</span> {{ $expense->payment_method }}</div>
        <div><span>Job Order:</span> {{ $expense->jobOrder->order_no ?? '-' }}</div>
        <div><span>Customer:</span> {{ $expense->jobOrder->customer->name ?? '-' }}</div>
        <div><span>Vehicle:</span> {{ $expense->vehicle->vehicle_no ?? '-' }}</div>
        <div><span>Description:</span> {{ $expense->description ?: '-' }}</div>
        @if($expense->notes)
            <div style="grid-column: span 2"><span>Notes:</span> {{ $expense->notes }}</div>
        @endif
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th style="width:65%">Particulars</th>
                <th class="text-end">Amount (PKR)</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>{{ $expense->description ?: $expense->category }}</td>
                <td class="text-end num strong">{{ number_format((float) $expense->amount, 2) }}</td>
            </tr>
            <tr>
                <td class="text-end strong">Total</td>
                <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format((float) $expense->amount, 2) }}</td>
            </tr>
            </tbody>
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Amount in Words:</b> {{ amount_in_words($expense->amount) }}</p>

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
