@extends('partials.print-head')

@section('title', 'Job Orders')

@section('doc-title')
    <b>JOB ORDERS REPORT</b>
    <span>{{ $orders->count() }} order(s)</span>
@endsection

@section('doc-body')
    @php $activeFilters = array_filter($filters, fn ($v) => $v !== null && $v !== ''); @endphp
    @if($activeFilters)
        <div class="print-meta">
            @if(!empty($filters['q'])) <div><span>Search:</span> {{ $filters['q'] }}</div> @endif
            @if(!empty($filters['status'])) <div><span>Status:</span> {{ status_label($filters['status']) }}</div> @endif
        </div>
    @endif

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>#</th>
                <th>Job Order No.</th>
                <th>Customer</th>
                <th>Description</th>
                <th>BL No.</th>
                <th>Container No.</th>
                <th>Vessel</th>
                <th>Status</th>
                <th>DO Status</th>
                <th>Date</th>
                <th class="text-end">Amount</th>
            </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $order->order_no }}</td>
                    <td>{{ $order->customer->name ?? '-' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($order->description, 40) }}</td>
                    <td>{{ $order->bl_no ?: '-' }}</td>
                    <td>{{ $order->container_no ?: '-' }}</td>
                    <td>{{ $order->vessel_name ?: '-' }}</td>
                    <td>{{ status_label($order->status) }}</td>
                    <td>{{ ($order->do_status ?? 'pending') === 'received' ? 'DO Received' : 'DO Pending' }}</td>
                    <td class="nowrap">{{ fmt_date($order->order_date) }}</td>
                    <td class="text-end num">{{ number_format((float) $order->total_amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="empty-row">Koi job order nahi mila.</td></tr>
            @endforelse
            </tbody>
            @if($orders->count())
                <tfoot>
                <tr>
                    <td colspan="10" class="text-end strong">Grand Total</td>
                    <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format($totalAmount, 2) }}</td>
                </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Total in Words:</b> {{ amount_in_words($totalAmount) }}</p>

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
