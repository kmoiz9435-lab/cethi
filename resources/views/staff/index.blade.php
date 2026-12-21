@extends('layouts.app')

@section('title', 'Staff')

@section('content')
    <div class="page-head">
        <div>
            <h2>Staff</h2>
            <p>Employees, salary aur advance ka record.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('staff.print', request()->query()) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('staff.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Staff Member</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Staff</div><div class="value">{{ $staff->total() }}</div></div>
        <div class="stat"><div class="label">Active Staff</div><div class="value v-green">{{ $activeCount }}</div></div>
        <div class="stat"><div class="label">Monthly Salary (Active)</div><div class="value">{{ pkr($monthlySalary) }}</div><div class="sub">Total monthly payroll</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('staff.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, emp no, designation, phone...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request('q'))
                    <a href="{{ route('staff.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Emp No.</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Phone</th>
                        <th class="text-end">Salary</th>
                        <th class="text-end">Salary Paid</th>
                        <th class="text-end">Advance</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($staff as $s)
                        <tr>
                            <td class="muted">{{ $staff->firstItem() + $loop->index }}</td>
                            <td class="strong">{{ $s->emp_no }}</td>
                            <td><a class="link" href="{{ route('staff.show', $s) }}">{{ $s->name }}</a></td>
                            <td>{{ $s->designation ?: '-' }}</td>
                            <td>{{ $s->phone ?: '-' }}</td>
                            <td class="text-end num">{{ pkr($s->salary) }}</td>
                            <td class="text-end num v-green">{{ pkr($s->salary_paid) }}</td>
                            <td class="text-end num v-gold">{{ pkr($s->advance_paid) }}</td>
                            <td><span class="badge {{ $s->is_active ? 'badge-completed' : 'badge-cancelled' }}">{{ $s->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('staff.print-statement', $s) }}" target="_blank" title="Print / PDF">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('staff.show', $s) }}" title="View">@include('partials.icon', ['name' => 'eye'])</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('staff.edit', $s) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('staff.destroy', $s) }}" data-confirm="Staff member {{ $s->name }} aur unki payments delete karni hain?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="empty-row">Koi staff member add nahi hua.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $staff->links() }}
        </div>
    </div>
@endsection
