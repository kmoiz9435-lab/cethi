@extends('partials.print-head')

@section('title', $voucher->typeLabel($voucher->type) . ' ' . $voucher->voucher_no)

@section('doc-title')
    <b>{{ $voucher->title() }}</b>
    <span>{{ $voucher->voucher_no }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Voucher No:</span> <b>{{ $voucher->voucher_no }}</b></div>
        <div><span>Date:</span> {{ fmt_date($voucher->voucher_date) }}</div>
        <div><span>{{ $voucher->partyLabel() }}:</span> <b>{{ $voucher->party }}</b></div>
        <div><span>Payment Method:</span> {{ $voucher->payment_method }}</div>
        @if($voucher->reference)
            <div><span>Reference:</span> {{ $voucher->reference }}</div>
        @endif
        @if($voucher->customer)
            <div><span>Customer:</span> {{ $voucher->customer->name }}</div>
        @endif
        @if($voucher->jobOrder)
            <div><span>Job Order:</span> {{ $voucher->jobOrder->order_no }}</div>
        @endif
        @if($voucher->investor)
            <div><span>Investor:</span> {{ $voucher->investor->name }}</div>
        @endif
        @if($voucher->account)
            <div><span>Account:</span> <b>{{ $voucher->account->title }}</b></div>
        @endif
        <div><span>Direction:</span> {{ $voucher->directionLabel() }}</div>
        <div><span>Prepared By:</span> {{ $voucher->creator->name ?? '-' }}</div>
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th style="width:65%">Particulars / Description</th>
                <th class="text-end">Amount (PKR)</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>{{ $voucher->description ?: $voucher->typeLabel($voucher->type) }}</td>
                <td class="text-end num strong">{{ number_format((float) $voucher->amount, 2) }}</td>
            </tr>
            <tr>
                <td class="text-end strong">Total</td>
                <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format((float) $voucher->amount, 2) }}</td>
            </tr>
            </tbody>
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Amount in Words:</b> {{ amount_in_words($voucher->amount) }}</p>

    @if($voucher->remarks)
        <p style="margin-top:8px; font-size:13px;"><b>Remarks:</b> {{ $voucher->remarks }}</p>
    @endif

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        @if($voucher->isReceipt())
            <div>Receiver's Signature</div>
        @else
            <div>Authorized Signature</div>
        @endif
    </div>
@endsection
