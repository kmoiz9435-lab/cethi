@extends('layouts.app')

@section('title', 'Investor ' . $investor->name)

@section('content')
    @php $net = $totals['balance'] ?? ($totals['invested'] - $totals['withdrawn']); @endphp
    <div class="page-head">
        <div>
            <h2>{{ $investor->name }}</h2>
            <p>Investor Ledger @if($investor->phone) Â· {{ $investor->phone }} @endif</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('investors.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('investors.print-statement', $investor) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('investors.edit', $investor) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'edit']) Edit</a>
                <form class="inline" method="POST" action="{{ route('investors.destroy', $investor) }}" data-confirm="Investor {{ $investor->name }} aur saari transactions delete karni hain?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit">@include('partials.icon', ['name' => 'trash']) Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Invested</div><div class="value v-blue">{{ pkr($totals['invested']) }}</div></div>
        <div class="stat"><div class="label">Profit Paid</div><div class="value v-gold">{{ pkr($totals['profit']) }}</div></div>
        <div class="stat"><div class="label">Withdrawn</div><div class="value v-red">{{ pkr($totals['withdrawn']) }}</div></div>
        <div class="stat"><div class="label">Payable Now</div><div class="value {{ $net > 0 ? 'v-red' : 'v-green' }}">{{ pkr($net) }}</div><div class="sub">{{ $net > 0 ? 'Investor ko wapis dena hai' : 'Hisab clear / advance hai' }}</div></div>
    </div>

    @if(auth()->user()->canEdit())
        <div class="card no-print" style="margin-bottom:16px">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'plus']) Add Investment / Transaction</div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('investors.transactions.store', $investor) }}">
                    @csrf
                    <div class="form-grid cols-4" style="align-items:end;">
                        <div class="field">
                            <label for="inv_type">Type <span class="req">*</span></label>
                            <select id="inv_type" name="type" required>
                                <option value="investment" @selected(old('type') === 'investment')>Investment (+)</option>
                                <option value="profit" @selected(old('type') === 'profit')>Profit Paid</option>
                                <option value="withdrawal" @selected(old('type') === 'withdrawal')>Withdrawal (-)</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="inv_amount">Amount (PKR) <span class="req">*</span></label>
                            <input type="number" id="inv_amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount') }}" placeholder="e.g. 500000">
                        </div>
                        <div class="field">
                            <label for="inv_date">Date <span class="req">*</span></label>
                            <input type="date" id="inv_date" name="txn_date" required value="{{ old('txn_date', now()->toDateString()) }}">
                        </div>
                        <div class="field">
                            <label for="inv_method">Method (Optional)</label>
                            <input type="text" id="inv_method" name="method" value="{{ old('method', 'Cash') }}" placeholder="Cash / Bank / Cheque">
                        </div>
                        <div class="field col-3">
                            <label for="inv_notes">Notes (Optional)</label>
                            <input type="text" id="inv_notes" name="notes" value="{{ old('notes') }}" placeholder="Tafseel...">
                        </div>
                        <div class="field">
                            <button type="submit" class="btn btn-primary" style="width:100%;">Save Transaction</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card" style="margin-bottom:16px">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'money']) Investor Ledger (Full Flow)</div>
            <div class="muted small">Investment (+) Â· Wapis diya (âˆ’) Â· Profit alag column me</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Particulars</th>
                        <th>Doc No.</th>
                        <th class="text-end">Investment (+)</th>
                        <th class="text-end">Returned (âˆ’)</th>
                        <th class="text-end">Profit Paid</th>
                        <th class="text-end">Balance</th>
                        <th class="text-end no-print">Print</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td class="nowrap">{{ fmt_date($entry['date']) }}</td>
                            <td>{{ $entry['particulars'] }}</td>
                            <td class="strong nowrap">{{ $entry['doc'] }}</td>
                            <td class="text-end num v-green">{{ $entry['investment'] > 0 ? number_format($entry['investment'], 2) : '-' }}</td>
                            <td class="text-end num v-red">{{ $entry['returned'] > 0 ? number_format($entry['returned'], 2) : '-' }}</td>
                            <td class="text-end num v-gold">{{ $entry['profit'] > 0 ? number_format($entry['profit'], 2) : '-' }}</td>
                            <td class="text-end num strong">{{ number_format($entry['balance'], 2) }}</td>
                            <td class="text-end no-print">
                                @if($entry['url'])
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ $entry['url'] }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-row">Abhi koi ledger entry nahi.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="4" class="text-end strong">Totals</td>
                        <td class="text-end num strong">{{ number_format($totals['ledger_in'] ?? 0, 2) }}</td>
                        <td class="text-end num strong">{{ number_format($totals['returned'] ?? 0, 2) }}</td>
                        <td class="text-end num strong">{{ number_format($totals['profit_paid'] ?? 0, 2) }}</td>
                        <td class="text-end num strong">{{ number_format($net, 2) }}</td>
                        <td class="no-print"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

            <div class="card" style="margin-bottom:12px;">
                <div class="card-body" style="display:flex;flex-wrap:wrap;gap:20px;padding:10px 16px;font-size:13px;align-items:center;">
                    <span><strong>Phone:</strong> {{ $investor->phone ?: '-' }}</span>
                    <span><strong>Email:</strong> {{ $investor->email ?: '-' }}</span>
                    <span><strong>Address:</strong> {{ $investor->address ?: '-' }}</span>
                    @if($investor->notes)<span><strong>Notes:</strong> {{ $investor->notes }}</span>@endif
                </div>
            </div>
    <div class="card" style="margin-top:16px;">
        <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'lines']) 1. Total Investment (Shipping Line-wise)</div></div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>Shipping Line</th>
                        <th style="text-align:center">Deposits</th>
                        <th style="text-align:right">Amount Paid</th>
                        <th style="text-align:right">Refunded</th>
                        <th style="text-align:right">Outstanding</th>
                        <th style="text-align:center">CR / DR</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $invDeposits = $investor->deposits()->with(['shippingLine', 'jobOrder'])->orderByDesc('deposit_date')->get();
                        $byShippingLine = $invDeposits->groupBy(fn ($d) => $d->shippingLine->name ?? 'Direct / Unspecified');
                    @endphp
                    @forelse($byShippingLine as $lineName => $grp)
                        @php $out = $grp->sum(fn ($d) => $d->outstanding()); @endphp
                        <tr>
                            <td><strong>{{ $lineName }}</strong></td>
                            <td class="text-center">{{ $grp->count() }}</td>
                            <td class="text-end num">{{ pkr($grp->sum('deposit_amount')) }}</td>
                            <td class="text-end num" style="color:#059669;">{{ pkr($grp->sum('refund_amount')) }}</td>
                            <td class="text-end num" style="color:#dc2626;">{{ pkr($out) }}</td>
                            <td class="text-center"><strong>{{ $out > 0 ? 'DR' : 'CR' }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-row">Koi shipping line deposit entry nahi hai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:16px;">
        <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'chart']) 2. Shipment &amp; Job Order Commission Ledger</div></div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>Deposit No.</th>
                        <th>Job Order</th>
                        <th>Shipping Line</th>
                        <th>Deposit Date</th>
                        <th style="text-align:right">Invested (Deposit)</th>
                        <th style="text-align:center">Commission %</th>
                        <th style="text-align:right">Commission (PKR)</th>
                        <th>Collected By</th>
                        <th>Status</th>
                        <th style="text-align:center">CR / DR</th>
                        <th class="no-print">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $invDeposits = $investor->deposits()->with(['shippingLine', 'jobOrder'])->orderByDesc('deposit_date')->get();
                    @endphp
                    @forelse($invDeposits as $dep)
                        @php
                            $comm = (float) ($dep->investor_profit ?? 0);
                            $pct = $dep->deposit_amount > 0 ? ($comm / $dep->deposit_amount) * 100 : 0;
                        @endphp
                        <tr>
                            <td><a href="{{ route('deposits.show', $dep) }}"><strong>{{ $dep->deposit_no }}</strong></a></td>
                            <td>
                                @if($dep->jobOrder)
                                    <a href="{{ route('job-orders.show', $dep->jobOrder) }}"><strong>{{ $dep->jobOrder->order_no }}</strong></a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $dep->shippingLine->name ?? '-' }}</td>
                            <td>{{ fmt_date($dep->deposit_date) }}</td>
                            <td class="text-end num">{{ pkr($dep->deposit_amount) }}</td>
                            <td class="text-center num">{{ number_format($pct, 2) }}%</td>
                            <td class="text-end num" style="color:#059669;"><strong>{{ pkr($comm) }}</strong></td>
                            <td>{{ ucfirst($dep->collected_by ?? 'Office') }}</td>
                            <td>{{ ucfirst($dep->status ?? 'Held') }}</td>
                            <td class="text-center"><strong style="color:{{ $comm > 0 ? '#059669' : '#64748b' }};">{{ $comm > 0 ? 'CR' : 'DR' }}</strong></td>
                            <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('deposits.show', $dep) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty-row">Koi deposit / commission entry nahi hai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
