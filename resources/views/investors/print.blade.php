@extends('partials.print-head')

@section('title', 'Investors')

@section('doc-title')
    <b>INVESTORS REPORT</b>
    <span>{{ $investors->count() }} investor(s)</span>
@endsection

@section('doc-body')
    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>#</th>
                <th>Investor</th>
                <th>Phone</th>
                <th class="text-end">Invested</th>
                <th class="text-end">Profit Paid</th>
                <th class="text-end">Withdrawn</th>
                <th class="text-end">Net Capital</th>
            </tr>
            </thead>
            <tbody>
            @forelse($investors as $inv)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $inv->name }}</td>
                    <td>{{ $inv->phone ?: '-' }}</td>
                    <td class="text-end num">{{ number_format((float) $inv->invested, 2) }}</td>
                    <td class="text-end num">{{ number_format((float) $inv->profit_paid, 2) }}</td>
                    <td class="text-end num">{{ number_format((float) $inv->withdrawn, 2) }}</td>
                    <td class="text-end num strong">{{ number_format((float) $inv->invested - (float) $inv->withdrawn, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-row">Koi investor nahi mila.</td></tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="3" class="text-end strong">Totals</td>
                <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format($totals['invested'], 2) }}</td>
                <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format($totals['profit'], 2) }}</td>
                <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format($totals['withdrawn'], 2) }}</td>
                <td class="text-end num strong" style="border-top:2px solid #0f172a;">{{ number_format($totals['invested'] - $totals['withdrawn'], 2) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Net Capital in Words:</b> {{ amount_in_words($totals['invested'] - $totals['withdrawn']) }}</p>

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
