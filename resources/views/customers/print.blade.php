@extends('partials.print-head')

@section('title', 'Customer Statement ' . $customer->name)

@section('doc-title')
    <b>CUSTOMER STATEMENT</b>
    <span>{{ $customer->name }}</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Customer:</span> <b>{{ $customer->name }}</b></div>
        <div><span>Company:</span> {{ $customer->company ?: '-' }}</div>
        <div><span>Phone:</span> {{ $customer->phone ?: '-' }}</div>
        <div><span>Email:</span> {{ $customer->email ?: '-' }}</div>
        <div style="grid-column: span 2"><span>Address:</span> {{ $customer->address ?: '-' }}</div>
        <div><span>Total Billed:</span> <b>{{ pkr($billed) }}</b></div>
        <div><span>Total Received:</span> <b>{{ pkr($received) }}</b></div>
        <div><span>Balance:</span> <b>{{ pkr($balance) }}</b> {{ $balance > 0 ? '(Receivable)' : ($balance < 0 ? '(Advance)' : '(Clear)') }}</div>
        <div><span>Date:</span> {{ fmt_date(now()) }}</div>
    </div>

    <h3 style="font-size:14px;margin:16px 0 8px;">Job Orders ({{ $customer->jobOrders->count() }})</h3>
    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead><tr><th>#</th><th>Order No.</th><th>Date</th><th>Description</th><th>Status</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse($customer->jobOrders as $order)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $order->order_no }}</td>
                    <td class="nowrap">{{ fmt_date($order->order_date) }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($order->description, 50) }}</td>
                    <td>{{ status_label($order->status) }}</td>
                    <td class="text-end num">{{ number_format((float) $order->total_amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">Koi job order nahi.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr><td colspan="5" class="text-end strong">Total Billed</td><td class="text-end num strong">{{ number_format($billed, 2) }}</td></tr></tfoot>
        </table>
    </div>

    <h3 style="font-size:14px;margin:16px 0 8px;">Payments Received ({{ $customer->payments->count() }})</h3>
    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead><tr><th>#</th><th>Date</th><th>Job Order</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse($customer->payments as $payment)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="nowrap">{{ fmt_date($payment->payment_date) }}</td>
                    <td>{{ $payment->jobOrder->order_no ?? '-' }}</td>
                    <td>{{ $payment->method }}</td>
                    <td>{{ $payment->reference ?: '-' }}</td>
                    <td class="text-end num">{{ number_format((float) $payment->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">Koi payment record nahi.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr><td colspan="5" class="text-end strong">Total Received</td><td class="text-end num strong">{{ number_format($received, 2) }}</td></tr></tfoot>
        </table>
    </div>

    <h3 style="font-size:14px;margin:16px 0 8px;">Vouchers ({{ $customer->vouchers->count() }})</h3>
    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead><tr><th>#</th><th>Voucher No.</th><th>Date</th><th>Type</th><th>Party</th><th>Job Order</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse($customer->vouchers as $voucher)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $voucher->voucher_no }}</td>
                    <td class="nowrap">{{ fmt_date($voucher->voucher_date) }}</td>
                    <td>{{ \App\Models\Voucher::typeLabel($voucher->type) }}</td>
                    <td>{{ $voucher->party }}</td>
                    <td>{{ $voucher->jobOrder->order_no ?? '-' }}</td>
                    <td class="text-end num">{{ number_format((float) $voucher->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-row">Koi voucher nahi.</td></tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="6" class="text-end strong">Receipt / Payment</td>
                <td class="text-end num strong">{{ number_format((float) $customer->vouchers->where('type', 'receipt')->sum('amount'), 2) }} / {{ number_format((float) $customer->vouchers->where('type', 'payment')->sum('amount'), 2) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Balance in Words:</b> {{ amount_in_words(abs($balance)) }}</p>

    <div class="sign-row">
        <div>Customer Signature</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
