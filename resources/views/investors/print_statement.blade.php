@extends('partials.print-head')

@section('title', 'Investor Statement ' . $investor->name)

@section('doc-title')
    <b>INVESTOR STATEMENT</b>
    <span>{{ $investor->name }}</span>
@endsection

@section('doc-body')
    @php $net = $totals['balance'] ?? ($totals['invested'] - $totals['withdrawn']); @endphp
    <div class="print-meta">
        <div><span>Investor:</span> <b>{{ $investor->name }}</b></div>
        <div><span>Phone:</span> {{ $investor->phone ?: '-' }}</div>
        <div><span>Email:</span> {{ $investor->email ?: '-' }}</div>
        <div><span>Address:</span> {{ $investor->address ?: '-' }}</div>
        <div><span>Total Invested:</span> <b>{{ pkr($totals['invested']) }}</b></div>
        <div><span>Profit Paid:</span> {{ pkr($totals['profit']) }}</div>
        <div><span>Withdrawn:</span> {{ pkr($totals['withdrawn']) }}</div>
        <div><span>Balance Payable:</span> <b>{{ pkr($net) }}</b></div>
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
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
            </tr>
            </thead>
            <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="nowrap">{{ fmt_date($entry['date']) }}</td>
                    <td>{{ $entry['particulars'] }}</td>
                    <td class="strong nowrap">{{ $entry['doc'] }}</td>
                    <td class="text-end num">{{ $entry['investment'] > 0 ? number_format($entry['investment'], 2) : '-' }}</td>
                    <td class="text-end num">{{ $entry['returned'] > 0 ? number_format($entry['returned'], 2) : '-' }}</td>
                    <td class="text-end num">{{ $entry['profit'] > 0 ? number_format($entry['profit'], 2) : '-' }}</td>
                    <td class="text-end num strong">{{ number_format($entry['balance'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty-row">Koi ledger entry nahi.</td></tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="4" class="text-end strong">Totals</td>
                <td class="text-end num strong">{{ number_format($totals['ledger_in'] ?? 0, 2) }}</td>
                <td class="text-end num strong">{{ number_format($totals['returned'] ?? 0, 2) }}</td>
                <td class="text-end num strong">{{ number_format($totals['profit_paid'] ?? 0, 2) }}</td>
                <td class="text-end num strong">{{ number_format($net, 2) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Balance in Words:</b> {{ amount_in_words(abs($net)) }}</p>

    <div class="sign-row">
        <div>Investor Signature</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
