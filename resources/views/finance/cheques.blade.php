@extends('layouts.app')

@section('title', 'Cheque Management')

@section('content')
    <div class="page-head">
        <div>
            <h2>Cheque Management</h2>
            <p>Cheque se ki gayi saari receipts aur payments ek jagah.</p>
        </div>
        <div class="head-actions">
            <button type="button" class="btn btn-outline" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
            @if(auth()->user()->canEdit())
                <a href="{{ route('vouchers.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Voucher</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Cheque Entries</div><div class="value">{{ $rows->count() }}</div></div>
        <div class="stat"><div class="label">Total Cheque Amount</div><div class="value v-red">{{ pkr($total) }}</div></div>
    </div>

    <div class="card">
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>#</th><th>Date</th><th>Doc No.</th><th>Type</th><th>Party / Category</th><th>Cheque Ref</th><th>Description</th><th class="text-end">Amount</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td class="nowrap">{{ fmt_date($row['date']) }}</td>
                            <td class="strong nowrap">{{ $row['no'] }}</td>
                            <td>{{ $row['kind'] }}</td>
                            <td>{{ $row['party'] }}</td>
                            <td>{{ $row['reference'] ?: '-' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($row['description'] ?: '-', 34) }}</td>
                            <td class="text-end num strong">{{ pkr($row['amount']) }}</td>
                            <td class="text-end"><a class="btn btn-outline btn-icon btn-sm" href="{{ $row['url'] }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-row">Koi cheque entry nahi mili.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
