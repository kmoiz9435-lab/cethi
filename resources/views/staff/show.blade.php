@extends('layouts.app')

@section('title', 'Staff ' . $member->name)

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $member->name }} {!! $member->is_active ? '<span class="badge badge-completed">Active</span>' : '<span class="badge badge-cancelled">Inactive</span>' !!}</h2>
            <p>{{ $member->emp_no }} · {{ $member->designation ?: 'Staff' }}@if($member->phone) · {{ $member->phone }}@endif</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('staff.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('staff.print-statement', $member) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('staff.edit', $member) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'edit']) Edit</a>
                <form class="inline" method="POST" action="{{ route('staff.destroy', $member) }}" data-confirm="{{ $member->name }} aur unki saari payments delete karni hain?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit">@include('partials.icon', ['name' => 'trash']) Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Monthly Salary</div><div class="value">{{ pkr($member->salary) }}</div></div>
        <div class="stat"><div class="label">Total Salary Paid</div><div class="value v-green">{{ pkr($totals['salary']) }}</div></div>
        <div class="stat"><div class="label">Total Advance</div><div class="value v-gold">{{ pkr($totals['advance']) }}</div></div>
        <div class="stat"><div class="label">Total Bonus</div><div class="value v-purple">{{ pkr($totals['bonus']) }}</div></div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'money']) Salary &amp; Payment History</div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>Date</th><th>Type</th><th class="text-end">Amount</th><th>For Month</th><th>Notes</th>@if(auth()->user()->canEdit())<th class="text-end">Action</th>@endif</tr></thead>
                        <tbody>
                        @forelse($member->payments as $p)
                            <tr>
                                <td class="nowrap">{{ fmt_date($p->pay_date) }}</td>
                                <td>{!! status_badge($p->type) !!}</td>
                                <td class="text-end num strong">{{ pkr($p->amount) }}</td>
                                <td>{{ $p->for_month ?: '-' }}</td>
                                <td>{{ $p->notes ?: '-' }}</td>
                                @if(auth()->user()->canEdit())
                                    <td class="text-end">
                                        <form class="inline" method="POST" action="{{ route('staff-payments.destroy', $p) }}" data-confirm="Ye payment entry delete karni hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-row">Abhi koi payment record nahi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            @if(auth()->user()->canEdit())
                <div class="card">
                    <div class="card-head">
                        <div class="card-title">@include('partials.icon', ['name' => 'plus']) Add Payment</div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('staff.payments.store', $member) }}">
                            @csrf
                            <div class="form-grid">
                                <div class="field">
                                    <label for="type">Type <span class="req">*</span></label>
                                    <select id="type" name="type" required>
                                        <option value="salary" @selected(old('type') === 'salary')>Salary</option>
                                        <option value="advance" @selected(old('type') === 'advance')>Advance</option>
                                        <option value="bonus" @selected(old('type') === 'bonus')>Bonus</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="amount">Amount (PKR) <span class="req">*</span></label>
                                    <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount') }}">
                                </div>
                                <div class="field">
                                    <label for="pay_date">Date <span class="req">*</span></label>
                                    <input type="date" id="pay_date" name="pay_date" required value="{{ old('pay_date', now()->toDateString()) }}">
                                </div>
                                <div class="field">
                                    <label for="for_month">For Month</label>
                                    <input type="month" id="for_month" name="for_month" value="{{ old('for_month', now()->format('Y-m')) }}">
                                </div>
                                <div class="field col-2">
                                    <label for="notes">Notes</label>
                                    <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Short note">
                                </div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Save Payment</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-head">
                    <div class="card-title">@include('partials.icon', ['name' => 'staff']) Staff Info</div>
                </div>
                <div class="card-body">
                    <div class="dl" style="grid-template-columns:1fr">
                        <div class="dl-item"><div class="dt">Employee No.</div><div class="dd">{{ $member->emp_no }}</div></div>
                        <div class="dl-item"><div class="dt">Designation</div><div class="dd">{{ $member->designation ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Phone</div><div class="dd">{{ $member->phone ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Email</div><div class="dd">{{ $member->email ?: '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Joining Date</div><div class="dd">{{ $member->joining_date ? fmt_date($member->joining_date) : '-' }}</div></div>
                        <div class="dl-item" style="border-bottom:none"><div class="dt">Address</div><div class="dd">{{ $member->address ?: '-' }}</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
