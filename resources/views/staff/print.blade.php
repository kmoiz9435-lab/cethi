@extends('partials.print-head')

@section('title', 'Staff')

@section('doc-title')
    <b>STAFF &amp; PAYROLL REPORT</b>
    <span>{{ $staff->count() }} member(s)</span>
@endsection

@section('doc-body')
    <div class="print-meta">
        <div><span>Active Staff:</span> <b>{{ $activeCount }}</b></div>
        <div><span>Monthly Salary (Active):</span> <b>{{ pkr($monthlySalary) }}</b></div>
    </div>

    <div class="table-wrap">
        <table class="tbl" style="border:1px solid #e2e7f0">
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
                <th class="text-end">Bonus</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            @forelse($staff as $s)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="strong">{{ $s->emp_no }}</td>
                    <td>{{ $s->name }}</td>
                    <td>{{ $s->designation ?: '-' }}</td>
                    <td>{{ $s->phone ?: '-' }}</td>
                    <td class="text-end num">{{ number_format((float) $s->salary, 2) }}</td>
                    <td class="text-end num">{{ number_format((float) $s->salary_paid, 2) }}</td>
                    <td class="text-end num">{{ number_format((float) $s->advance_paid, 2) }}</td>
                    <td class="text-end num">{{ number_format((float) $s->bonus_paid, 2) }}</td>
                    <td>{{ $s->is_active ? 'Active' : 'Inactive' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="empty-row">Koi staff member nahi mila.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="sign-row">
        <div>Prepared By</div>
        <div>Accounts</div>
        <div>Authorized Signature</div>
    </div>
@endsection
