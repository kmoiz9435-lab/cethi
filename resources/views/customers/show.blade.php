@extends('layouts.app')

@section('title', 'Customer ' . $customer->name)

@section('content')
    @php
        $billed = $customer->totalBilled();
        $received = $customer->totalReceived();
        $balance = $billed - $received;
    @endphp

    <div class="page-head">
        <div>
            <h2>{{ $customer->name }}</h2>
            <p>{{ $customer->company ?: 'Customer Ledger' }}@if($customer->phone) · {{ $customer->phone }}@endif</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('customers.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('customers.print', $customer) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('job-orders.create', ['customer_id' => $customer->id]) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Job Order</a>
                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline">@include('partials.icon', ['name' => 'edit']) Edit</a>
                <form class="inline" method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="Customer {{ $customer->name }} delete karna hai?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit">@include('partials.icon', ['name' => 'trash']) Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Billed</div><div class="value v-blue">{{ pkr($billed) }}</div><div class="sub">{{ $customer->jobOrders->count() }} job order(s)</div></div>
        <div class="stat"><div class="label">Total Received</div><div class="value v-green">{{ pkr($received) }}</div><div class="sub">{{ $customer->payments->count() }} payment(s)</div></div>
        <div class="stat"><div class="label">Balance (Receivable)</div><div class="value {{ $balance > 0 ? 'v-red' : 'v-green' }}">{{ pkr($balance) }}</div><div class="sub">{{ $balance > 0 ? 'Customer se lena hai' : ($balance < 0 ? 'Advance jama hai' : 'Hisab clear hai') }}</div></div>
    </div>

    <div class="two-col">
        <div class="card" style="grid-column: 1 / -1">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'job']) Job Orders</div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr><th>Order No.</th><th>Description</th><th>Size</th><th class="text-center">Qty</th><th class="text-end">Total</th><th>Status</th><th>Date</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td><a class="link" href="{{ route('job-orders.show', $order) }}">{{ $order->order_no }}</a></td>
                                <td>{{ \Illuminate\Support\Str::limit($order->description, 36) }}</td>
                                <td>{{ $order->size }}</td>
                                <td class="text-center">{{ $order->qty }}</td>
                                <td class="text-end num">{{ pkr($order->total_amount) }}</td>
                                <td>{!! status_badge($order->status) !!}</td>
                                <td class="nowrap">{{ fmt_date($order->order_date) }}</td>
                                <td class="text-end"><a class="btn btn-outline btn-icon btn-sm" href="{{ route('job-orders.show', $order) }}" title="View">@include('partials.icon', ['name' => 'eye'])</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Is customer ka koi job order nahi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="two-col">
        <div class="card" style="grid-column: 1 / -1">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'money']) Vouchers</div>
                @if(auth()->user()->canEdit())
                    <div style="display:flex;gap:6px">
                        <a href="{{ route('vouchers.create', ['type' => 'receipt', 'customer_id' => $customer->id, 'party' => $customer->name]) }}" class="btn btn-outline btn-sm">+ Receipt Voucher</a>
                        <a href="{{ route('vouchers.create', ['type' => 'payment', 'customer_id' => $customer->id, 'party' => $customer->name]) }}" class="btn btn-outline btn-sm">+ Payment Voucher</a>
                    </div>
                @endif
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>Voucher No.</th><th>Type</th><th>Date</th><th>Party</th><th>Job Order</th><th>Method / Ref</th><th class="text-end">Amount</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        @forelse($customer->vouchers as $voucher)
                            <tr>
                                <td class="strong">{{ $voucher->voucher_no }}</td>
                                <td>
                                    @if($voucher->isReceipt())
                                        <span class="badge" style="background:var(--green-bg);color:var(--green);">Receipt</span>
                                    @else
                                        <span class="badge" style="background:var(--red-bg);color:var(--red);">Payment</span>
                                    @endif
                                </td>
                                <td class="nowrap">{{ fmt_date($voucher->voucher_date) }}</td>
                                <td>{{ $voucher->party }}</td>
                                <td>
                                    @if($voucher->jobOrder)
                                        <a class="link" href="{{ route('job-orders.show', $voucher->jobOrder) }}">{{ $voucher->jobOrder->order_no }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $voucher->payment_method }}{{ $voucher->reference ? ' · ' . $voucher->reference : '' }}</td>
                                <td class="text-end num strong">{{ pkr($voucher->amount) }}</td>
                                <td class="text-end"><a class="btn btn-outline btn-icon btn-sm" href="{{ route('vouchers.print', $voucher) }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Is customer ke koi voucher nahi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'money']) Payment History</div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>Date</th><th class="text-end">Amount</th><th>Method</th><th>Reference</th><th>Job Order</th>@if(auth()->user()->canEdit())<th class="text-end">Action</th>@endif</tr></thead>
                        <tbody>
                        @forelse($customer->payments as $payment)
                            <tr>
                                <td class="nowrap">{{ fmt_date($payment->payment_date) }}</td>
                                <td class="text-end num strong v-green">{{ pkr($payment->amount) }}</td>
                                <td>{{ $payment->method }}</td>
                                <td>{{ $payment->reference ?: '-' }}</td>
                                <td>{{ $payment->jobOrder->order_no ?? '-' }}</td>
                                @if(auth()->user()->canEdit())
                                    <td class="text-end">
                                        <form class="inline" method="POST" action="{{ route('payments.destroy', $payment) }}" data-confirm="Ye payment entry delete karni hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-row">Abhi koi payment record nahi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            @if(auth()->user()->canEdit())
                <div class="card">
                    <div class="card-head">
                        <div class="card-title">@include('partials.icon', ['name' => 'plus']) Add Payment</div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('customers.payments.store', $customer) }}">
                            @csrf
                            <div class="form-grid">
                                <div class="field">
                                    <label for="amount">Amount (PKR) <span class="req">*</span></label>
                                    <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount') }}">
                                </div>
                                <div class="field">
                                    <label for="payment_date">Date <span class="req">*</span></label>
                                    <input type="date" id="payment_date" name="payment_date" required value="{{ old('payment_date', now()->toDateString()) }}">
                                </div>
                                <div class="field">
                                    <label for="method">Method <span class="req">*</span></label>
                                    <select id="method" name="method" required>
                                        @foreach(['Cash', 'Bank Transfer', 'Cheque', 'Online'] as $m)
                                            <option value="{{ $m }}" @selected(old('method') === $m)>{{ $m }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="job_order_id">Job Order (optional)</label>
                                    <select id="job_order_id" name="job_order_id">
                                        <option value="">-- General Payment --</option>
                                        @foreach($orders as $o)
                                            <option value="{{ $o->id }}" @selected(old('job_order_id') == $o->id)>{{ $o->order_no }} – {{ pkr($o->total_amount) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="reference">Reference (optional)</label>
                                    <input type="text" id="reference" name="reference" value="{{ old('reference') }}" placeholder="Cheque no / Txn id">
                                </div>
                                <div class="field">
                                    <label for="notes">Notes</label>
                                    <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Short note">
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Save Payment</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-head">
                    <div class="card-title">@include('partials.icon', ['name' => 'customers']) Customer Info</div>
                </div>
                <div class="card-body">
                    <div class="dl" style="grid-template-columns:1fr">
                        <div class="dl-item"><div class="dt">Company</div><div class="dd">{{ $customer->company ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Phone</div><div class="dd">{{ $customer->phone ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Email</div><div class="dd">{{ $customer->email ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Address</div><div class="dd">{{ $customer->address ?: '-' }}</div></div>
                        <div class="dl-item" style="border-bottom:none"><div class="dt">Notes</div><div class="dd">{{ $customer->notes ?: '-' }}</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
