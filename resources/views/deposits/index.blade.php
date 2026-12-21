@extends('layouts.app')

@section('title', 'Security Deposits')

@section('content')
    <div class="page-head">
        <div>
            <h2>Security Deposits</h2>
            <p>Shipping lines ke paas jama security deposits aur empty container wapisi par refund ka record.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('shipping-lines.index') }}" class="btn btn-outline">@include('partials.icon', ['name' => 'lines']) Shipping Lines</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('deposits.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Deposit</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Deposited</div><div class="value">{{ pkr($totals['deposited']) }}</div><div class="sub">{{ $totals['total_count'] }} container(s)</div></div>
        <div class="stat"><div class="label">Outstanding (wapas aana hai)</div><div class="value v-red">{{ pkr($totals['outstanding']) }}</div><div class="sub">{{ $totals['pending_count'] }} pending / partial</div></div>
        <div class="stat"><div class="label">Refund Received</div><div class="value v-green">{{ pkr($totals['refunded']) }}</div><div class="sub">Shipping lines se wapas mila</div></div>
        <div class="stat"><div class="label">Deducted by Lines</div><div class="value v-gold">{{ pkr($totals['deducted']) }}</div><div class="sub">Refund mein kami</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('deposits.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Deposit no, container no, line, customer...">
                </div>
                <div class="field">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        @foreach(['pending' => 'Pending (refund nahi aaya)', 'partial' => 'Partial', 'refunded' => 'Refunded', 'deducted' => 'Deducted'] as $st => $lbl)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Shipping Line</label>
                    <select name="line">
                        <option value="">All Lines</option>
                        @foreach($lines as $l)
                            <option value="{{ $l->id }}" @selected(request('line') == $l->id)>{{ $l->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-dark" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'status', 'line']))
                    <a href="{{ route('deposits.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Deposit No.</th>
                        <th>Shipping Line</th>
                        <th>Container</th>
                        <th>Customer / Job Order</th>
                        <th class="text-end">Deposit Amount</th>
                        <th>Deposit Date</th>
                        <th>Status</th>
                        <th class="text-end">Refund / Outstanding</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($deposits as $d)
                        <tr>
                            <td class="muted">{{ $deposits->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('deposits.show', $d) }}">{{ $d->deposit_no }}</a></td>
                            <td>{{ $d->shippingLine->name ?? '-' }}</td>
                            <td class="nowrap"><b>{{ $d->container_no }}</b>@if($d->container_size) <span class="muted small">{{ $d->container_size }}</span>@endif</td>
                            <td>
                                {{ $d->jobOrder->customer->name ?? '-' }}
                                @if($d->jobOrder)<div class="muted small">{{ $d->jobOrder->order_no }}</div>@endif
                            </td>
                            <td class="text-end num strong">{{ pkr($d->deposit_amount) }}</td>
                            <td class="nowrap">{{ fmt_date($d->deposit_date) }}</td>
                            <td>{!! status_badge($d->status) !!}</td>
                            <td class="text-end num">
                                @if($d->isPending())
                                    <span class="v-red strong">{{ pkr($d->deposit_amount) }} pending</span>
                                @elseif($d->status === 'partial')
                                    <span class="v-gold strong">{{ pkr($d->outstanding()) }} baqi</span>
                                    <div class="muted small">Refund: {{ pkr($d->refund_amount) }}</div>
                                @else
                                    <span class="v-green strong">Refund: {{ pkr($d->refund_amount) }}</span>
                                    @if($d->deduction() > 0)
                                        <div class="v-red small">Deducted: {{ pkr($d->deduction()) }}</div>
                                    @endif
                                @endif
                            </td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('deposits.print', $d) }}" target="_blank" title="Print / PDF">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-dark btn-sm" href="{{ route('deposits.show', $d) }}" title="Shipline Application / Refund">Apply / Refund</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('deposits.edit', $d) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('deposits.destroy', $d) }}" data-confirm="Deposit {{ $d->deposit_no }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="empty-row">Koi security deposit record nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $deposits->links() }}
        </div>
    </div>
@endsection
