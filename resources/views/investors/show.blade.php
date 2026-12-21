@extends('layouts.app')

@section('title', 'Investor ' . $investor->name)

@section('content')
    @php $net = $totals['balance'] ?? ($totals['invested'] - $totals['withdrawn']); @endphp
    <div class="page-head">
        <div>
            <h2>{{ $investor->name }}</h2>
            <p>Investor Ledger @if($investor->phone) · {{ $investor->phone }} @endif</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('investors.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('investors.print-statement', $investor) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            @if(auth()->user()->canEdit() && $net > 0)
                <a href="{{ route('vouchers.create', ['type' => 'payment', 'investor_id' => $investor->id, 'party' => $investor->name, 'amount' => $net]) }}" class="btn btn-dark">@include('partials.icon', ['name' => 'wallet-out']) Return Money</a>
            @endif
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

    <div class="card" style="margin-bottom:16px">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'money']) Investor Ledger (Full Flow)</div>
            <div class="muted small">Investment (+) · Wapis diya (−) · Profit alag column me</div>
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
                        <th class="text-end">Returned (−)</th>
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

    <div class="two-col">
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'investors']) Transactions</div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>Date</th><th>Type</th><th class="text-end">Amount</th><th>Method</th><th>Notes</th>@if(auth()->user()->canEdit())<th class="text-end">Action</th>@endif</tr></thead>
                        <tbody>
                        @forelse($investor->transactions as $txn)
                            <tr>
                                <td class="nowrap">{{ fmt_date($txn->txn_date) }}</td>
                                <td>{!! status_badge($txn->type) !!}</td>
                                <td class="text-end num strong">{{ pkr($txn->amount) }}</td>
                                <td>{{ $txn->method ?: '-' }}</td>
                                <td>{{ $txn->notes ?: '-' }}</td>
                                @if(auth()->user()->canEdit())
                                    <td class="text-end">
                                        <form class="inline" method="POST" action="{{ route('investor-transactions.destroy', $txn) }}" data-confirm="Ye transaction delete karni hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-row">Abhi koi transaction record nahi.</td></tr>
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
                        <div class="card-title">@include('partials.icon', ['name' => 'plus']) Add Transaction</div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('investors.transactions.store', $investor) }}">
                            @csrf
                            <div class="form-grid">
                                <div class="field">
                                    <label for="type">Type <span class="req">*</span></label>
                                    <select id="type" name="type" required>
                                        <option value="investment" @selected(old('type') === 'investment')>Investment (paisa diya)</option>
                                        <option value="profit" @selected(old('type') === 'profit')>Profit Paid (munafa diya)</option>
                                        <option value="withdrawal" @selected(old('type') === 'withdrawal')>Withdrawal (paisa nikala)</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="amount">Amount (PKR) <span class="req">*</span></label>
                                    <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount') }}">
                                </div>
                                <div class="field">
                                    <label for="txn_date">Date <span class="req">*</span></label>
                                    <input type="date" id="txn_date" name="txn_date" required value="{{ old('txn_date', now()->toDateString()) }}">
                                </div>
                                <div class="field">
                                    <label for="method">Method</label>
                                    <select id="method" name="method">
                                        @foreach(['Cash', 'Bank Transfer', 'Cheque', 'Online'] as $m)
                                            <option value="{{ $m }}" @selected(old('method') === $m)>{{ $m }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field col-2">
                                    <label for="notes">Notes</label>
                                    <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Short note">
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Save Transaction</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-head">
                    <div class="card-title">@include('partials.icon', ['name' => 'staff']) Investor Info</div>
                </div>
                <div class="card-body">
                    <div class="dl" style="grid-template-columns:1fr">
                        <div class="dl-item"><div class="dt">Phone</div><div class="dd">{{ $investor->phone ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Email</div><div class="dd">{{ $investor->email ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Address</div><div class="dd">{{ $investor->address ?: '-' }}</div></div>
                        <div class="dl-item" style="border-bottom:none"><div class="dt">Notes</div><div class="dd">{{ $investor->notes ?: '-' }}</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
