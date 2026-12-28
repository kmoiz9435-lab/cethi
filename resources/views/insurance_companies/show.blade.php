@extends('layouts.app')

@section('title', 'Insurance Company ' . $company->name)

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $company->name }}</h2>
            <p>Insurance Company Commission Ledger @if($company->phone) · {{ $company->phone }} @endif</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('insurance-companies.index') }}" class="btn btn-outline">Back</a>
            <button type="button" class="btn btn-outline" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
            @if(auth()->user()->canEdit())
                <a href="{{ route('vouchers.create', ['type' => 'payment', 'party' => $company->name, 'amount' => $balance > 0 ? $balance : null, 'description' => 'Insurance commission payment to ' . $company->name]) }}" class="btn btn-dark">+ Pay Commission</a>
                <a href="{{ route('insurance-companies.edit', $company) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'edit']) Edit</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Jobs</div><div class="value">{{ $orders->count() }}</div></div>
        <div class="stat"><div class="label">Total Duty</div><div class="value v-blue">{{ pkr($totalDuty) }}</div></div>
        <div class="stat"><div class="label">Commission Payable (+)</div><div class="value v-green">{{ pkr($totalCommission) }}</div></div>
        <div class="stat"><div class="label">Paid (-)</div><div class="value v-gold">{{ pkr($totalPaid ?? 0) }}</div></div>
        <div class="stat"><div class="label">Remaining Balance</div><div class="value {{ ($balance ?? 0) > 0 ? 'v-red' : 'v-green' }}">{{ pkr($balance ?? 0) }}</div></div>
    </div>

    <div class="card" style="margin-bottom:16px;">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'money']) Insurance Company Ledger (Debit / Credit)</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Doc No.</th>
                        <th>Particulars</th>
                        <th class="text-end">Payable (+)</th>
                        <th class="text-end">Paid (-)</th>
                        <th class="text-end">Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($ledgerEntries ?? [] as $le)
                        <tr>
                            <td class="nowrap">{{ fmt_date($le['date']) }}</td>
                            <td class="strong"><a class="link" href="{{ $le['url'] }}">{{ $le['doc'] }}</a></td>
                            <td>{{ $le['particulars'] }}</td>
                            <td class="text-end num v-green">{{ $le['credit'] > 0 ? pkr($le['credit']) : '-' }}</td>
                            <td class="text-end num v-red">{{ $le['debit'] > 0 ? pkr($le['debit']) : '-' }}</td>
                            <td class="text-end num strong">{{ pkr($le['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-row">Abhi koi ledger entry nahi hai.</td></tr>
                    @endforelse
                    </tbody>
                    @if(isset($ledgerEntries) && $ledgerEntries->count())
                        <tfoot>
                        <tr>
                            <td colspan="3" class="text-end strong">Totals</td>
                            <td class="text-end num v-green">{{ pkr($totalCommission) }}</td>
                            <td class="text-end num v-red">{{ pkr($totalPaid ?? 0) }}</td>
                            <td class="text-end num strong">{{ pkr($balance ?? 0) }}</td>
                        </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'chart']) Job Order-wise Insurance Commission Ledger</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Job Order #</th>
                        <th>Customer</th>
                        <th>GD No.</th>
                        <th class="text-end">Assessment</th>
                        <th class="text-end">Duty</th>
                        <th class="text-center">Comm. %</th>
                        <th class="text-end">Commission (PKR)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td class="nowrap">{{ fmt_date($o->order_date) }}</td>
                            <td><a class="link" href="{{ route('job-orders.show', $o) }}"><strong>{{ $o->order_no }}</strong></a></td>
                            <td>{{ $o->customer->name ?? '-' }}</td>
                            <td>{{ $o->gd_no ?: '-' }}</td>
                            <td class="text-end num">{{ pkr($o->assessable_value ?? 0) }}</td>
                            <td class="text-end num">{{ pkr($o->duty ?? 0) }}</td>
                            <td class="text-center num">{{ number_format((float) ($o->insurance_commission_percent ?? 0), 2) }}%</td>
                            <td class="text-end num strong v-green">{{ pkr($o->insurance_commission_amount ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Is insurance company ka koi job order nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                    @if($orders->count())
                        <tfoot>
                        <tr>
                            <td colspan="4" class="text-end strong">Totals</td>
                            <td class="text-end num">{{ pkr($totalAssessment) }}</td>
                            <td class="text-end num">{{ pkr($totalDuty) }}</td>
                            <td></td>
                            <td class="text-end num v-green">{{ pkr($totalCommission) }}</td>
                        </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@endsection
