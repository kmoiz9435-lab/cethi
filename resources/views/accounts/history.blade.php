@extends('layouts.app')

@section('title', 'Account History ' . $account->code)

@section('content')
    <div class="page-head">
        <div>
            <h2>Account History</h2>
            <p>{{ $account->code }} · {{ $account->title }} · {{ $account->category->name ?? 'No Head' }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('accounts.ledger', $account) }}" class="btn btn-outline">Ledger</a>
            <a href="{{ route('accounts.index') }}" class="btn btn-outline">Back</a>
            <button type="button" class="btn btn-dark" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'clock']) Changes ({{ $account->histories->count() }})</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>#</th><th>Date / Time</th><th>Action</th><th>Details</th><th>By</th></tr></thead>
                    <tbody>
                    @forelse($account->histories as $history)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td class="nowrap">{{ $history->created_at ? $history->created_at->format('d M Y, h:i A') : '-' }}</td>
                            <td><span class="badge badge-planned">{{ $history->action }}</span></td>
                            <td>{{ $history->changes ?: '-' }}</td>
                            <td>{{ $history->user->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-row">Koi history record nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
