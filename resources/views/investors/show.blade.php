@extends('layouts.app')

@section('title', 'Investor ' . $investor->name)

@section('content')
    @php $net = $totals['balance'] ?? 0; @endphp
    <div class="page-head">
        <div>
            <h2>{{ $investor->name }}</h2>
            <p>Investor Ledger @if($investor->phone) · {{ $investor->phone }} @endif</p>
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
        <div class="stat"><div class="label">Total Invested (CR)</div><div class="value v-blue">{{ pkr($totals['ledger_cr'] ?? 0) }}</div></div>
        <div class="stat"><div class="label">Paid / Returned (DR)</div><div class="value v-red">{{ pkr($totals['ledger_dr'] ?? 0) }}</div></div>
        <div class="stat"><div class="label">Commission Payable</div><div class="value {{ ($totals['commission_payable'] ?? 0) > 0 ? 'v-red' : 'v-green' }}">{{ pkr($totals['commission_payable'] ?? 0) }}</div><div class="sub">Earned: {{ pkr($totals['commission_total'] ?? 0) }}</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'money']) Investor Ledger</div>
            <div class="muted small">CR = Investment / Deposit · DR = Payment / Withdrawal</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Job No</th>
                        <th>Particulars</th>
                        <th class="text-end">Investment (+)</th>
                        <th class="text-center">CR / DR</th>
                        <th class="text-end">Commission</th>
                        <th class="text-end no-print">Print</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td class="nowrap">{{ fmt_date($entry['date']) }}</td>
                            <td class="strong nowrap">{{ $entry['job_no'] }}</td>
                            <td><strong>{{ $entry['particulars'] }}</strong></td>
                            <td class="text-end num {{ $entry['cr_dr'] === 'CR' ? 'v-green' : 'v-red' }}">
                                {{ $entry['investment'] > 0 ? number_format($entry['investment'], 2) : '-' }}
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $entry['cr_dr'] === 'CR' ? 'badge-green' : 'badge-red' }}">{{ $entry['cr_dr'] }}</span>
                            </td>
                            <td class="text-end num {{ $entry['commission'] < 0 ? 'v-green' : ($entry['commission'] > 0 ? 'v-red' : 'muted') }}">
                                {{ $entry['commission'] != 0 ? number_format(abs($entry['commission']), 2) : '-' }}
                            </td>
                            <td class="text-end no-print">
                                @if($entry['url'])
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ $entry['url'] }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Abhi koi ledger entry nahi.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="4" class="text-end strong">Totals</td>
                        <td class="text-end num strong">{{ number_format($net, 2) }}</td>
                        <td class="text-center strong">{{ $net >= 0 ? 'CR' : 'DR' }}</td>
                        <td class="text-end num strong">{{ number_format($totals['commission_payable'] ?? 0, 2) }}</td>
                        <td class="no-print"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
