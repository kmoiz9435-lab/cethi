@extends('partials.print-head')

@section('title', 'Vouchers')

@section('doc-title')
    <b>VOUCHERS REPORT</b>
    <span>{{ $vouchers->count() }} voucher(s)</span>
@endsection

@section('doc-body')
    @php $activeFilters = array_filter($filters, fn ($v) => $v !== null && $v !== ''); @endphp
    @if($activeFilters)
        <div class="print-meta">
            @if(!empty($filters['q'])) <div><span>Search:</span> {{ $filters['q'] }}</div> @endif
            @if(!empty($filters['type'])) <div><span>Type:</span> {{ \App\Models\Voucher::typeLabel($filters['type']) }}</div> @endif
            @if(!empty($filters['from'])) <div><span>From:</span> {{ fmt_date($filters['from']) }}</div> @endif
            @if(!empty($filters['to'])) <div><span>To:</span> {{ fmt_date($filters['to']) }}</div> @endif
        </div>
    @endif

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>#</th>
                <th>Voucher No.</th>
                <th>Type</th>
                <th>Date</th>
                <th>Party</th>
                <th>Job Order</th>
                <th>Account</th>
                <th>Method / Ref</th>
                <th class="text-end">Amount</th>
            </tr>
            </thead>
            <tbody>
            @forelse($vouchers as $voucher)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $voucher->voucher_no }}</td>
                    <td>{{ \App\Models\Voucher::typeLabel($voucher->type) }}</td>
                    <td class="nowrap">{{ fmt_date($voucher->voucher_date) }}</td>
                    <td>{{ $voucher->party }}</td>
                    <td>{{ $voucher->jobOrder->order_no ?? '-' }}</td>
                    <td>{{ $voucher->account->title ?? '-' }}</td>
                    <td>{{ $voucher->payment_method }}{{ $voucher->reference ? ' · ' . $voucher->reference : '' }}</td>
                    <td class="text-end num">{{ number_format((float) $voucher->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty-row">Koi voucher nahi mila.</td></tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="8" class="text-end strong">Receipt Total</td>
                <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format($receiptTotal, 2) }}</td>
            </tr>
            <tr>
                <td colspan="8" class="text-end strong">Payment Total</td>
                <td class="text-end num strong">{{ number_format($paymentTotal, 2) }}</td>
            </tr>
            <tr>
                <td colspan="8" class="text-end strong">Journal Total</td>
                <td class="text-end num strong">{{ number_format($journalTotal, 2) }}</td>
            </tr>
            <tr>
                <td colspan="8" class="text-end strong">Net (Receipt − Payment)</td>
                <td class="text-end num strong">{{ number_format($receiptTotal - $paymentTotal, 2) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Net in Words:</b> {{ amount_in_words($receiptTotal - $paymentTotal) }}</p>

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
