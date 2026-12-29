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

        @if(isset($staffSummaries) && $staffSummaries->count())
            @php
                $sumGiven = (float) $staffSummaries->sum('given');
                $sumSpent = (float) $staffSummaries->sum('spent');
                $sumOutstanding = (float) $staffSummaries->sum('outstanding');
            @endphp
            <div class="card" style="margin-bottom:16px;">
                <div class="card-head" style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                    <div class="card-title">@include('partials.icon', ['name' => 'wallet']) Staff Outstanding Payment Summary (Kis Ke Paas Kitni Payment Hai)</div>
                    @if(in_array(auth()->user()->role ?? '', ['admin', 'accountant'], true))
                        <a href="{{ route('vouchers.create', ['type' => 'payment', 'staff_id' => $member->id]) }}" class="btn btn-primary btn-sm no-print">+ Assign via Voucher</a>
                    @endif
                </div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                            <tr>
                                <th>Emp No.</th>
                                <th>Staff Member</th>
                                <th>Designation</th>
                                <th class="text-end">Total Given (+)</th>
                                <th class="text-end">Total Expenses (-)</th>
                                <th class="text-end">Outstanding Balance</th>
                                <th class="no-print text-end">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($staffSummaries as $ss)
                                <tr @if($member && $member->id === $ss['id']) style="background:#f0fdfa;" @endif>
                                    <td class="strong">{{ $ss['emp_no'] }}</td>
                                    <td><strong>{{ $ss['name'] }}</strong></td>
                                    <td>{{ $ss['designation'] }}</td>
                                    <td class="text-end num v-green">{{ pkr($ss['given']) }}</td>
                                    <td class="text-end num v-red">{{ pkr($ss['spent']) }}</td>
                                    <td class="text-end num strong {{ $ss['outstanding'] > 0 ? 'v-blue' : ($ss['outstanding'] < 0 ? 'v-red' : 'muted') }}">{{ pkr($ss['outstanding']) }}</td>
                                    <td class="no-print text-end">
                                        <div class="row-actions" style="justify-content:flex-end">
                                            <a href="{{ route('staff.portal', ['staff_id' => $ss['id']]) }}#staff-ledger" class="btn btn-outline btn-sm">View Ledger</a>
                                            @if(auth()->user()->canEdit())
                                                <a href="{{ route('staff.edit', $ss['id']) }}" class="btn btn-outline btn-icon btn-sm" title="Edit Staff">@include('partials.icon', ['name' => 'edit'])</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr>
                                <td colspan="3">Total All Staff</td>
                                <td class="text-end num">{{ pkr($sumGiven) }}</td>
                                <td class="text-end num">{{ pkr($sumSpent) }}</td>
                                <td class="text-end num">{{ pkr($sumOutstanding) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <div id="staff-ledger" class="card" style="margin-bottom:16px;">
            <div class="card-head" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <div class="card-title">@include('partials.icon', ['name' => 'chart']) {{ $member->name }} — Complete Ledger (Debit / Credit)</div>
                <div class="no-print" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <a href="{{ route('staff.portal', ['staff_id' => $member->id, 'scope' => 'all']) }}#staff-ledger" class="btn {{ ($scope ?? 'all') === 'all' ? 'btn-primary' : 'btn-outline' }} btn-sm">All Entries</a>
                    <a href="{{ route('staff.portal', ['staff_id' => $member->id, 'scope' => 'job']) }}#staff-ledger" class="btn {{ ($scope ?? 'all') === 'job' ? 'btn-primary' : 'btn-outline' }} btn-sm">Job-wise Only</a>
                    <a href="{{ route('staff.portal', ['staff_id' => $member->id, 'scope' => 'general']) }}#staff-ledger" class="btn {{ ($scope ?? 'all') === 'general' ? 'btn-primary' : 'btn-outline' }} btn-sm">General (No Job)</a>
                    <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Print Ledger</button>
                </div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Particulars / Details</th>
                            <th>Job #</th>
                            <th class="text-end">Credit (+)</th>
                            <th class="text-end">Debit (-)</th>
                            <th class="text-end">Balance</th>
                            <th class="no-print text-end">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php $shownLedger = $filteredLedger ?? $ledger; @endphp
                        @forelse($shownLedger as $row)
                            <tr>
                                <td class="nowrap">{{ fmt_date($row['date']) }}</td>
                                <td>
                                    @if($row['type'] === 'plus')
                                        <span class="badge badge-green">Credit (+)</span>
                                    @else
                                        <span class="badge badge-red">Debit (-)</span>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $row['title'] }}</strong><br>
                                    <span style="color:#64748b;font-size:12px;">{{ $row['detail'] }}</span>
                                </td>
                                <td>
                                    @if($row['job_order'])
                                        <span class="badge badge-blue">{{ $row['job_order'] }}</span>
                                    @else
                                        <span class="muted small">General</span>
                                    @endif
                                </td>
                                <td class="text-end num" style="color:#059669;">{{ $row['plus'] > 0 ? pkr($row['plus']) : '-' }}</td>
                                <td class="text-end num" style="color:#dc2626;">{{ $row['minus'] > 0 ? pkr($row['minus']) : '-' }}</td>
                                <td class="text-end num"><strong>{{ pkr($row['balance']) }}</strong></td>
                                <td class="no-print text-end">
                                    <div class="row-actions" style="justify-content:flex-end">
                                        @if(!empty($row['print_url']))
                                            <a class="btn btn-outline btn-icon btn-sm" href="{{ $row['print_url'] }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a>
                                        @endif
                                        @if(auth()->user()->canEdit() && !empty($row['edit_url']))
                                            <a class="btn btn-outline btn-icon btn-sm" href="{{ $row['edit_url'] }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Is filter mein koi ledger entry nahi hai.</td></tr>
                        @endforelse
                        </tbody>
                        @if($shownLedger->count())
                            <tfoot>
                            <tr>
                                <td colspan="4" class="text-end strong">Total (Shown Entries)</td>
                                <td class="text-end num v-green">{{ pkr($shownLedger->sum('plus')) }}</td>
                                <td class="text-end num v-red">{{ pkr($shownLedger->sum('minus')) }}</td>
                                <td class="text-end num strong">{{ pkr($balance) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="two-col" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">
            <div class="card">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'job']) Job-wise Expenses Breakdown</div></div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                            <tr>
                                <th>Job Order #</th>
                                <th class="text-center">Entries</th>
                                <th class="text-end">Total Debit (PKR)</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($jobWiseSummary ?? [] as $jw)
                                <tr>
                                    <td class="strong">
                                        @if($jw['job_order_id'])
                                            <a class="link" href="{{ route('job-orders.show', $jw['job_order_id']) }}">{{ $jw['order_no'] }}</a>
                                        @else
                                            {{ $jw['order_no'] }}
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $jw['count'] }}</td>
                                    <td class="text-end num strong v-red">{{ pkr($jw['total']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="empty-row">Abhi koi job-wise expense nahi hai.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'expenses']) General Summary (Baghair Job Ke)</div></div>
                <div class="card-body">
                    <div class="stat-row" style="margin:0;">
                        <div class="stat"><div class="label">General Entries</div><div class="value">{{ $generalExpenseCount ?? 0 }}</div></div>
                        <div class="stat"><div class="label">General Total Debit</div><div class="value v-red">{{ pkr($generalExpenseTotal ?? 0) }}</div></div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
