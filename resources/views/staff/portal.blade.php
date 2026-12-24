@extends('layouts.app')

@section('title', 'Staff Portal & Expense Ledger')

@section('content')
    <div class="page-head">
        <div>
            <h2>Staff Portal &amp; Expense Ledger</h2>
            <p>Daily payment (+) aur staff ke tamam expenses (-) ka mukammal hisab — kahan kitna kharch hua.</p>
        </div>
        @if(in_array(auth()->user()->role ?? '', ['admin', 'accountant'], true) && $allStaff->count() > 0)
            <form method="GET" action="{{ route('staff.portal') }}" class="head-actions no-print" style="display:flex;gap:8px;align-items:center;">
                <select name="staff_id" onchange="this.form.submit()" style="padding:8px 12px;border-radius:8px;border:1px solid #cbd5e1;">
                    @foreach($allStaff as $s)
                        <option value="{{ $s->id }}" @selected($member && $member->id === $s->id)>{{ $s->name }} ({{ $s->emp_no }})</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if(! $member)
        <div class="card"><div class="card-body">Koi active staff member nahi mila.</div></div>
    @else
        <div class="stat-row">
            <div class="stat"><div class="label">Staff Member</div><div class="value" style="font-size:18px;">{{ $member->name }}</div></div>
            <div class="stat"><div class="label">Daily Allowance</div><div class="value">{{ pkr($member->daily_payment ?? 0) }}</div></div>
            <div class="stat"><div class="label">Total Cash Given (+)</div><div class="value v-green">{{ pkr($totalGiven) }}</div></div>
            <div class="stat"><div class="label">Total Expenses (-)</div><div class="value v-red">{{ pkr($totalSpent) }}</div></div>
            <div class="stat">
                <div class="label">Remaining Balance</div>
                <div class="value {{ $balance >= 0 ? 'v-green' : 'v-red' }}">{{ pkr($balance) }}</div>
            </div>
        </div>

        @if(in_array(auth()->user()->role ?? '', ['admin', 'accountant'], true))
            <div class="card no-print" style="margin-bottom:16px;">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'money']) Assign Payment (+ Cash to Staff)</div></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('staff.portal.payment') }}">
                        @csrf
                        <input type="hidden" name="staff_id" value="{{ $member->id }}">
                        <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
                            <div class="field">
                                <label>Amount (PKR) *</label>
                                <input type="number" name="amount" min="0.01" step="0.01" required placeholder="0.00">
                            </div>
                            <div class="field">
                                <label>Date *</label>
                                <input type="date" name="pay_date" required value="{{ now()->toDateString() }}">
                            </div>
                            <div class="field">
                                <label>Bank / Payment Method *</label>
                                <select name="payment_method" required>
                                    <optgroup label="Standard Methods">
                                        <option value="Cash">Cash</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="Online Transfer">Online Transfer</option>
                                    </optgroup>
                                    @if(isset($bankAccounts) && $bankAccounts->isNotEmpty())
                                        <optgroup label="Banks &amp; Accounts">
                                            @foreach($bankAccounts as $acc)
                                                <option value="{{ $acc->title }}">{{ $acc->title }} ({{ ucfirst($acc->type ?? 'bank') }})</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>
                            <div class="field">
                                <label>Notes / Purpose</label>
                                <input type="text" name="notes" placeholder="e.g. Port & transport expenses ke liye cash">
                            </div>
                        </div>
                        <div style="margin-top:12px;">
                            <button type="submit" class="btn btn-primary" style="background:#059669;border-color:#059669;">Assign Payment (+)</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="card no-print" style="margin-bottom:16px;">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'plus']) Add Expense (Kahan Kharch Hua)</div></div>
            <div class="card-body">
                <form method="POST" action="{{ route('staff.portal.expense') }}">
                    @csrf
                    <input type="hidden" name="staff_id" value="{{ $member->id }}">
                    <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
                        <div class="field">
                            <label>Category *</label>
                            <select name="category" required>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label>Amount (PKR) *</label>
                            <input type="number" name="amount" min="0.01" step="0.01" required placeholder="0.00">
                        </div>
                        <div class="field">
                            <label>Date *</label>
                            <input type="date" name="expense_date" required value="{{ now()->toDateString() }}">
                        </div>
                        <div class="field">
                            <label>Job Order (Optional)</label>
                            <select name="job_order_id">
                                <option value="">-- General / No Job --</option>
                                @foreach($jobOrders as $jo)
                                    <option value="{{ $jo->id }}">{{ $jo->order_no }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field" style="grid-column:span 2;">
                            <label>Where Spent / Description *</label>
                            <input type="text" name="description" required placeholder="e.g. Port gate pass, chai/khana, diesel, document courier...">
                        </div>
                    </div>
                    <div style="margin-top:12px;">
                        <button type="submit" class="btn btn-primary">Save Expense (-)</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'chart']) Staff Plus / Minus Ledger</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Particulars / Kahan Kharch Hua</th>
                            <th>Job #</th>
                            <th class="text-end">Plus (+)</th>
                            <th class="text-end">Minus (-)</th>
                            <th class="text-end">Balance</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($ledger as $row)
                            <tr>
                                <td>{{ $row['date'] }}</td>
                                <td>
                                    @if($row['type'] === 'plus')
                                        <span style="color:#059669;font-weight:700;">+ Cash</span>
                                    @else
                                        <span style="color:#dc2626;font-weight:700;">- Expense</span>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $row['title'] }}</strong><br>
                                    <span style="color:#64748b;font-size:12px;">{{ $row['detail'] }}</span>
                                </td>
                                <td>{{ $row['job_order'] ?: '-' }}</td>
                                <td class="text-end num" style="color:#059669;">{{ $row['plus'] > 0 ? '+' . pkr($row['plus']) : '-' }}</td>
                                <td class="text-end num" style="color:#dc2626;">{{ $row['minus'] > 0 ? '-' . pkr($row['minus']) : '-' }}</td>
                                <td class="text-end num"><strong>{{ pkr($row['balance']) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Abhi koi entry nahi hai.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
