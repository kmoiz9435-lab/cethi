@extends('partials.print-head')

@section('title', 'Shipping Line ' . $shippingLine->name)

@section('doc-title')
    <b>SHIPPING LINE STATEMENT</b>
    <span>{{ $shippingLine->name }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Shipping Line:</span> <b>{{ $shippingLine->name }}</b></div>
        <div><span>Contact Person:</span> {{ $shippingLine->contact_person ?: '-' }}</div>
        <div><span>Phone:</span> {{ $shippingLine->phone ?: '-' }}</div>
        <div><span>Email:</span> {{ $shippingLine->email ?: '-' }}</div>
        <div><span>Total Deposits:</span> {{ $shippingLine->deposits->count() }}</div>
        <div><span>Total Deposited:</span> <b>{{ pkr($deposited) }}</b></div>
        <div><span>Total Refunded:</span> {{ pkr($refunded) }}</div>
        <div><span>Outstanding:</span> <b>{{ pkr($outstanding) }}</b></div>
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>#</th>
                <th>Deposit No.</th>
                <th>Job Order</th>
                <th>Container No.</th>
                <th>Date</th>
                <th class="text-end">Deposit</th>
                <th class="text-end">Refunded</th>
                <th class="text-end">Outstanding</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            @forelse($shippingLine->deposits as $dep)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $dep->deposit_no }}</td>
                    <td>{{ $dep->jobOrder->order_no ?? '-' }}</td>
                    <td>{{ $dep->container_no ?: '-' }}</td>
                    <td class="nowrap">{{ fmt_date($dep->deposit_date) }}</td>
                    <td class="text-end num">{{ number_format((float) $dep->deposit_amount, 2) }}</td>
                    <td class="text-end num">{{ number_format((float) $dep->refund_amount, 2) }}</td>
                    <td class="text-end num strong">{{ number_format((float) $dep->outstanding(), 2) }}</td>
                    <td>{{ status_label($dep->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty-row">Is shipping line ka koi deposit record nahi hai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
