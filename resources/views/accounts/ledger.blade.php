@extends('layouts.app')

@section('title', 'Ledger ' . $account->title)

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $account->title }} <span class="badge {{ $account->is_active ? 'badge-completed' : 'badge-cancelled' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></h2>
            <p>{{ $account->code }} · {{ $account->category->name ?? 'No Head' }} · {{ $account->typeLabel() }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('accounts.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('accounts.history', $account) }}" class="btn btn-outline">History</a>
            <button type="button" class="btn btn-dark" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Opening Balance</div><div class="value">{{ pkr($account->opening_balance) }}</div></div>
        <div class="stat"><div class="label">Total In</div><div class="value v-green">{{ pkr($totalIn) }}</div></div>
        <div class="stat"><div class="label">Total Out</div><div class="value v-red">{{ pkr($totalOut) }}</div></div>
        <div class="stat"><div class="label">Closing Balance</div><div class="value {{ $closing < 0 ? 'v-red' : '' }}">{{ pkr(abs($closing)) }} {{ $closing < 0 ? 'Cr' : 'Dr' }}</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'money']) Account Ledger</div>
            <div class="muted small">Vouchers aur expenses jinki party/category is account ke naam se match karti hai.</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>#</th><th>Date</th><th>Doc No.</th><th>Particulars</th><th class="text-end">In (+)</th><th class="text-end">Out (−)</th><th class="text-end">Balance</th><th class="text-end">Print</th></tr>
                    </thead>
                    <tbody>
                    <tr style="background:#f8fafc;">
                        <td></td>
                        <td colspan="4" class="strong">Opening Balance</td>
                        <td></td>
                        <td></td>
                        <td class="text-end num strong">{{ number_format((float) $account->opening_balance, 2) }}</td>
                        <td></td>
                    </tr>
                    @forelse($entries as $entry)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td class="nowrap">{{ fmt_date($entry['date']) }}</td>
                            <td class="strong nowrap">{{ $entry['doc'] }}</td>
                            <td>{{ $entry['particulars'] }}</td>
                            <td class="text-end num" style="color:var(--green)">{{ $entry['in'] > 0 ? number_format($entry['in'], 2) : '-' }}</td>
                            <td class="text-end num" style="color:var(--red)">{{ $entry['out'] > 0 ? number_format($entry['out'], 2) : '-' }}</td>
                            <td class="text-end num strong">{{ number_format($entry['balance'], 2) }}</td>
                            <td class="text-end"><a class="btn btn-outline btn-icon btn-sm" href="{{ $entry['url'] }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Is account ke liye koi transaction nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="4" class="text-end strong">Totals</td>
                        <td class="text-end num strong">{{ number_format($totalIn, 2) }}</td>
                        <td class="text-end num strong">{{ number_format($totalOut, 2) }}</td>
                        <td class="text-end num strong">{{ number_format($closing, 2) }}</td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="card-title">Voucher Summary</div></div>
        <div class="card-body">
            <div class="dl">
                <div class="dl-item"><div class="dt">Receipt Vouchers</div><div class="dd">{{ pkr($receiptTotal) }}</div></div>
                <div class="dl-item"><div class="dt">Payment Vouchers</div><div class="dd">{{ pkr($paymentTotal) }}</div></div>
                <div class="dl-item"><div class="dt">Journal Vouchers</div><div class="dd">{{ pkr($journalTotal) }}</div></div>
                <div class="dl-item"><div class="dt">Closing in Words</div><div class="dd">{{ amount_in_words(abs($closing)) }}</div></div>
            </div>
        </div>
    </div>
@endsection
