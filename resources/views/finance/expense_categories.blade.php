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

    @if(auth()->user()->canEdit())
        <div class="card no-print" style="margin-bottom:16px;">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'plus']) Add New Category</div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('expense-categories.store') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                    @csrf
                    <div class="field" style="flex:1;min-width:220px;margin:0;">
                        <label for="category_name">Category Name <span class="req">*</span></label>
                        <input type="text" id="category_name" name="name" value="{{ old('name') }}" placeholder="e.g. Gate Pass, Labour, Agency Fee..." required>
                        @error('name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">+ Add Category</button>
                </form>

                @if(isset($savedCategories) && $savedCategories->count())
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;">
                        @foreach($savedCategories as $sc)
                            <div style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;background:#f1f5f9;border:1px solid #cbd5e1;font-size:0.82rem;font-weight:600;color:#0f172a;">
                                <span>{{ $sc->name }}</span>
                                <form method="POST" action="{{ route('expense-categories.destroy', $sc) }}" style="margin:0;display:inline;" onsubmit="return confirm('Category {{ addslashes($sc->name) }} delete karni hai?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Delete" style="border:none;background:transparent;color:#dc2626;cursor:pointer;font-weight:700;padding:0 2px;line-height:1;">&times;</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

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
