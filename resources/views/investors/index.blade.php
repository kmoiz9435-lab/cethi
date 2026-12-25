@extends('layouts.app')

@section('title', 'Investors')

@section('content')
    <div class="page-head">
        <div>
            <h2>Investors</h2>
            <p>Investors ka paisa, profit share aur withdrawals ka record.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('investors.print', request()->query()) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('investors.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Investor</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Invested</div><div class="value v-blue">{{ pkr($totals['invested']) }}</div></div>
        <div class="stat"><div class="label">Profit Paid</div><div class="value v-gold">{{ pkr($totals['profit']) }}</div></div>
        <div class="stat"><div class="label">Withdrawn</div><div class="value v-red">{{ pkr($totals['withdrawn']) }}</div></div>
        <div class="stat"><div class="label">Net Capital</div><div class="value">{{ pkr($totals['invested'] - $totals['withdrawn']) }}</div><div class="sub">Company ke paas investor capital</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('investors.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Investor ka naam ya phone...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request('q'))
                    <a href="{{ route('investors.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Investor</th>
                        <th>Phone</th>
                        <th class="text-end">Invested</th>
                        <th class="text-end">Profit Paid</th>
                        <th class="text-end">Withdrawn</th>
                        <th class="text-end">Net Capital</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($investors as $inv)
                        @php
                            $net = (float) $inv->invested - (float) $inv->withdrawn;
                            $lastInvTxn = $inv->transactions()->orderByDesc('txn_date')->orderByDesc('id')->first();
                        @endphp
                        <tr>
                            <td class="muted">{{ $investors->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('investors.show', $inv) }}">{{ $inv->name }}</a></td>
                            <td>{{ $inv->phone ?: '-' }}</td>
                            <td class="text-end num v-blue">{{ pkr($inv->invested) }}</td>
                            <td class="text-end num v-gold">{{ pkr($inv->profit_paid) }}</td>
                            <td class="text-end num v-red">{{ pkr($inv->withdrawn) }}</td>
                            <td class="text-end num strong">{{ pkr($net) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('vouchers.create', array_filter(['type' => 'payment', 'investor_id' => $inv->id, 'party' => $inv->name, 'amount' => $lastInvTxn?->amount])) }}" title="Clone / New Payment">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                    </a>
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('investors.print-statement', $inv) }}" title="Print / PDF">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('investors.show', $inv) }}" title="View">@include('partials.icon', ['name' => 'eye'])</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('investors.edit', $inv) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('investors.destroy', $inv) }}" data-confirm="Investor {{ $inv->name }} aur unki saari transactions delete karni hain?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Koi investor add nahi hua.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $investors->links() }}
        </div>
    </div>
@endsection
