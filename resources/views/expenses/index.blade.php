@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
    <div class="page-head">
        <div>
            <h2>Expenses</h2>
            <p>Rozana ke kharche: diesel, port charges, repairs, office aur misc.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('expenses.print', request()->query()) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print</a>
            @if(auth()->user()->canEdit() && $expenses->count())
                <a href="{{ route('expenses.batch-edit', ['ids' => $expenses->pluck('id')->implode(',')]) }}" class="btn btn-dark">@include('partials.icon', ['name' => 'edit']) Batch Edit All</a>
            @endif
            <a href="{{ route('expenses.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Expense</a>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Expenses (All Time)</div><div class="value">{{ pkr($grandTotal) }}</div></div>
        <div class="stat"><div class="label">Filtered Total</div><div class="value v-red">{{ pkr($filteredTotal) }}</div><div class="sub">{{ $expenses->total() }} record(s) match</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('expenses.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Expense no, description, category...">
                </div>
                <div class="field">
                    <label>Category</label>
                    <select name="category">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>From</label>
                    <input type="date" name="from" value="{{ request('from') }}">
                </div>
                <div class="field">
                    <label>To</label>
                    <input type="date" name="to" value="{{ request('to') }}">
                </div>
                <button class="btn btn-dark" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'category', 'from', 'to']))
                    <a href="{{ route('expenses.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Expense No.</th>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Staff</th>
                        <th>Job Order</th>
                        <th>Vehicle</th>
                        <th>Method</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($expenses as $exp)
                        <tr>
                            <td class="muted">{{ $expenses->firstItem() + $loop->index }}</td>
                            <td class="strong nowrap">
                                {{ $exp->expense_no }}
                                @if(($exp->row_count ?? 1) > 1)
                                    <span class="badge badge-blue" style="margin-left:4px;font-size:10px;">{{ $exp->row_count }} rows</span>
                                @endif
                            </td>
                            <td class="nowrap">{{ fmt_date($exp->expense_date) }}</td>
                            <td>
                                @foreach(($exp->group_categories ?? collect([$exp->category])) as $gc)
                                    <span class="badge badge-planned" style="margin:1px 0;">{{ $gc }}</span>
                                @endforeach
                            </td>
                            <td>{{ $exp->group_descriptions ?: ($exp->description ?: '-') }}</td>
                            <td class="nowrap">
                                @if($exp->staff)
                                    <a class="link" href="{{ route('staff.portal', ['staff_id' => $exp->staff->id]) }}">{{ $exp->staff->name }}</a>
                                @else
                                    <span class="muted">Office</span>
                                @endif
                            </td>
                            <td>
                                @if($exp->jobOrder)
                                    <a class="link" href="{{ route('job-orders.show', $exp->jobOrder) }}">{{ $exp->jobOrder->order_no }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $exp->vehicle->vehicle_no ?? '-' }}</td>
                            <td>{{ $exp->payment_method }}</td>
                            <td class="text-end num strong">{{ pkr($exp->group_total ?? $exp->amount) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('expenses.print-one', $exp) }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a>
                                    @if(auth()->user()->canEdit())
                                        @if(($exp->row_count ?? 1) > 1)
                                            <a class="btn btn-outline btn-icon btn-sm" href="{{ route('expenses.voucher.edit', ['expenseNo' => $exp->expense_no]) }}" title="Edit Voucher ({{ $exp->row_count }} rows)">@include('partials.icon', ['name' => 'edit'])</a>
                                        @else
                                            <a class="btn btn-outline btn-icon btn-sm" href="{{ route('expenses.edit', $exp) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        @endif
                                        <form class="inline" method="POST" action="{{ route('expenses.destroy', $exp) }}" data-confirm="Expense {{ $exp->expense_no }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @else
                                        <span class="muted small">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="empty-row">Koi expense record nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $expenses->links() }}
        </div>
    </div>
@endsection
