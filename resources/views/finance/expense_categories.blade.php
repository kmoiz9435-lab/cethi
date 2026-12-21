@extends('layouts.app')

@section('title', 'Expense Categories')

@section('content')
    <div class="page-head">
        <div>
            <h2>Expense Categories</h2>
            <p>Har category ka total kharcha aur kitni entries hain.</p>
        </div>
        <div class="head-actions">
            <button type="button" class="btn btn-outline" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
            @if(auth()->user()->canEdit())
                <a href="{{ route('expenses.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Expense</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'coins']) Category-wise Total</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>#</th><th>Category</th><th class="text-center">Entries</th><th class="text-end">Total Amount</th><th class="text-end">% Share</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse($categories as $row)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td class="strong">{{ $row->category }}</td>
                            <td class="text-center">{{ $row->cnt }}</td>
                            <td class="text-end num strong">{{ pkr($row->total) }}</td>
                            <td class="text-end">{{ $grandTotal > 0 ? number_format($row->total / $grandTotal * 100, 1) : '0.0' }}%</td>
                            <td class="text-end"><a class="btn btn-outline btn-sm" href="{{ route('expenses.index', ['category' => $row->category]) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-row">Koi expense record nahi.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="3" class="text-end strong">Grand Total</td>
                        <td class="text-end num strong">{{ pkr($grandTotal) }}</td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
