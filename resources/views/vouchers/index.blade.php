@extends('layouts.app')

@section('title', 'Vouchers')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ request('type') ? \App\Models\Voucher::typeLabel(request('type')) . 's' : 'All Vouchers' }}</h2>
            <p>Sab vouchers ek jagah: Receipt, Payment aur Journal vouchers.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('vouchers.print-list', request()->query()) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('vouchers.create', ['type' => 'journal']) }}" class="btn btn-outline">@include('partials.icon', ['name' => 'plus']) New Journal</a>
                <a href="{{ route('vouchers.create', ['type' => 'payment']) }}" class="btn btn-dark">@include('partials.icon', ['name' => 'plus']) New Payment</a>
                <a href="{{ route('vouchers.create', ['type' => 'receipt']) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Receipt</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat">
            <div class="label">Total Receipt Vouchers</div>
            <div class="value v-green">{{ pkr($receiptTotal) }}</div>
            <div class="sub">{{ $receiptCount }} voucher(s)</div>
        </div>
        <div class="stat">
            <div class="label">Total Payment Vouchers</div>
            <div class="value v-red">{{ pkr($paymentTotal) }}</div>
            <div class="sub">{{ $paymentCount }} voucher(s)</div>
        </div>
        <div class="stat">
            <div class="label">Total Journal Vouchers</div>
            <div class="value v-purple">{{ pkr($journalTotal) }}</div>
            <div class="sub">{{ $journalCount }} voucher(s)</div>
        </div>
        <div class="stat">
            <div class="label">Filtered Total</div>
            <div class="value">{{ pkr($filteredTotal) }}</div>
            <div class="sub">{{ $vouchers->total() }} record(s) match</div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('vouchers.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Voucher no, party, description, reference...">
                </div>
                <div class="field">
                    <label>Type</label>
                    <select name="type">
                        <option value="">All Types</option>
                        <option value="receipt" @selected(request('type') === 'receipt')>Receipt Voucher</option>
                        <option value="payment" @selected(request('type') === 'payment')>Payment Voucher</option>
                        <option value="journal" @selected(request('type') === 'journal')>Journal Voucher</option>
                    </select>
                </div>
                <div class="field">
                    <label>From</label>
                    <input type="date" name="from" value="{{ request('from') }}">
                </div>
                <div class="field">
                    <label>To</label>
                    <input type="date" name="to" value="{{ request('to') }}">
                </div>
                <button class="btn btn-dark" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'type', 'from', 'to']))
                    <a href="{{ route('vouchers.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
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
                        <th>Description</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($vouchers as $voucher)
                        <tr>
                            <td class="muted">{{ $vouchers->firstItem() + $loop->index }}</td>
                            <td class="strong nowrap">{{ $voucher->voucher_no }}</td>
                            <td>
                                @if($voucher->isReceipt())
                                    <span class="badge" style="background:var(--green-bg);color:var(--green);">Receipt</span>
                                @elseif($voucher->type === 'payment')
                                    <span class="badge" style="background:var(--red-bg);color:var(--red);">Payment</span>
                                @else
                                    <span class="badge" style="background:var(--purple-bg);color:var(--purple);">Journal</span>
                                @endif
                            </td>
                            <td class="nowrap">{{ fmt_date($voucher->voucher_date) }}</td>
                            <td>
                                <span class="strong">{{ $voucher->party }}</span>
                                <div class="muted small">{{ $voucher->partyLabel() }}</div>
                            </td>
                            <td>
                                @if($voucher->jobOrder)
                                    <a class="link" href="{{ route('job-orders.show', $voucher->jobOrder) }}">{{ $voucher->jobOrder->order_no }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $voucher->account->title ?? '-' }}</td>
                            <td class="nowrap">
                                {{ $voucher->payment_method }}
                                @if($voucher->reference)
                                    <div class="muted small">{{ $voucher->reference }}</div>
                                @endif
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($voucher->description ?: '-', 34) }}</td>
                            <td class="text-end num strong">{{ pkr($voucher->amount) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('vouchers.print', $voucher) }}" title="Print">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('vouchers.create', array_filter(['type' => $voucher->type, 'account_id' => $voucher->account_id, 'customer_id' => $voucher->customer_id, 'investor_id' => $voucher->investor_id, 'job_order_id' => $voucher->job_order_id, 'party' => $voucher->party, 'amount' => $voucher->amount, 'description' => $voucher->description])) }}" title="Clone / New Payment (Same Party)">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                    </a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('vouchers.edit', $voucher) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('vouchers.destroy', $voucher) }}" data-confirm="Voucher {{ $voucher->voucher_no }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty-row">Koi voucher nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $vouchers->links() }}
        </div>
    </div>
@endsection
