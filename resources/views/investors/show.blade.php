@extends('layouts.app')

@section('title', 'Investor ' . $investor->name)

@section('content')
    @php $net = $totals['invested'] - $totals['withdrawn']; @endphp
    <div class="page-head">
        <div>
            <h2>{{ $investor->name }}</h2>
            <p>Investor Ledger @if($investor->phone) · {{ $investor->phone }} @endif</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('investors.index') }}" class="btn btn-outline">Back</a>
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
        <div class="stat"><div class="label">Net Capital</div><div class="value">{{ pkr($net) }}</div><div class="sub">Invested − Withdrawn</div></div>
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
