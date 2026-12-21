@extends('partials.print-head')

@section('title', 'Staff Statement ' . $member->name)

@section('doc-title')
    <b>STAFF PAYMENT STATEMENT</b>
    <span>{{ $member->name }} ({{ $member->emp_no }})</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Employee:</span> <b>{{ $member->name }}</b></div>
        <div><span>Emp No:</span> {{ $member->emp_no }}</div>
        <div><span>Designation:</span> {{ $member->designation ?: '-' }}</div>
        <div><span>Phone:</span> {{ $member->phone ?: '-' }}</div>
        <div><span>Monthly Salary:</span> <b>{{ pkr($member->salary) }}</b></div>
        <div><span>Status:</span> {{ $member->is_active ? 'Active' : 'Inactive' }}</div>
        <div><span>Total Salary Paid:</span> {{ pkr($totals['salary']) }}</div>
        <div><span>Total Advance:</span> {{ pkr($totals['advance']) }}</div>
        <div><span>Total Bonus:</span> {{ pkr($totals['bonus']) }}</div>
        <div><span>Total Paid:</span> <b>{{ pkr($totals['salary'] + $totals['advance'] + $totals['bonus']) }}</b></div>
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
            <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Type</th>
                <th>For Month</th>
                <th>Notes</th>
                <th class="text-end">Amount</th>
            </tr>
            </thead>
            <tbody>
            @forelse($member->payments as $p)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="nowrap">{{ fmt_date($p->pay_date) }}</td>
                    <td>{{ status_label($p->type) }}</td>
                    <td>{{ $p->for_month ?: '-' }}</td>
                    <td>{{ $p->notes ?: '-' }}</td>
                    <td class="text-end num strong">{{ number_format((float) $p->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">Koi payment record nahi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <p style="margin-top:14px; font-size:13px;"><b>Total Paid in Words:</b> {{ amount_in_words($totals['salary'] + $totals['advance'] + $totals['bonus']) }}</p>

    <div class="sign-row">
        <div>Employee Signature</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
