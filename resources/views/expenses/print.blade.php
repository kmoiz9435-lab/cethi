@extends('partials.print-head')

@section('title', 'Expenses')

@section('doc-title')
    <b>EXPENSE REPORT</b>
    <span>{{ $expenses->count() }} record(s)</span>
@endsection

@section('doc-body')
    @php
        $activeFilters = array_filter($filters, fn ($v) => $v !== null && $v !== '');
    @endphp
    @if($activeFilters)
        <div class="print-meta">
            @if(!empty($filters['q'])) <div><span>Search:</span> {{ $filters['q'] }}</div> @endif
            @if(!empty($filters['category'])) <div><span>Category:</span> {{ $filters['category'] }}</div> @endif
            @if(!empty($filters['from'])) <div><span>From:</span> {{ fmt_date($filters['from']) }}</div> @endif
            @if(!empty($filters['to'])) <div><span>To:</span> {{ fmt_date($filters['to']) }}</div> @endif
        </div>
    @endif

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>#</th>
                <th>Expense No.</th>
                <th>Date</th>
                <th>Category</th>
                <th>Description</th>
                <th>Job Order</th>
                <th>Vehicle</th>
                <th>Method</th>
                <th class="text-end">Amount</th>
            </tr>
            </thead>
            <tbody>
            @forelse($expenses as $exp)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $exp->expense_no }}</td>
                    <td class="nowrap">{{ fmt_date($exp->expense_date) }}</td>
                    <td>{{ $exp->category }}</td>
                    <td>{{ $exp->description ?: '-' }}</td>
                    <td>{{ $exp->jobOrder->order_no ?? '-' }}</td>
                    <td>{{ $exp->vehicle->vehicle_no ?? '-' }}</td>
                    <td>{{ $exp->payment_method }}</td>
                    <td class="text-end num">{{ number_format((float) $exp->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty-row">Koi expense record nahi mila.</td></tr>
            @endforelse
            </tbody>
            @if($expenses->count())
                <tfoot>
                <tr>
                    <td colspan="8" class="text-end strong">Grand Total</td>
                    <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format($total, 2) }}</td>
                </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Total in Words:</b> {{ amount_in_words($total) }}</p>

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
