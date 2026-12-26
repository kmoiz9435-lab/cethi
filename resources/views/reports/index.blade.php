@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <style>
        .tbl th.text-end { text-align: right !important; }
        .tbl th.text-center { text-align: center !important; }
    </style>
    <div class="page-head">
        <div>
            <h2>Reports</h2>
            <p>Security deposits, customer ledger, job order profit/loss, expenses, staff payments aur investors ki reports.</p>
        </div>
        <div class="head-actions no-print">
            <button type="button" class="btn btn-primary" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print Report</button>
        </div>
    </div>

    <div class="tabs no-print">
        @foreach($tabs as $key => $label)
            <a class="tab {{ $tab === $key ? 'active' : '' }}" href="{{ route('reports', ['tab' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card no-print" style="margin-bottom:16px">
        <div class="card-body">
            <form class="filter-bar" style="margin:0;display:flex;flex-wrap:wrap;gap:10px;align-items:center;" method="GET" action="{{ route('reports') }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if($tab === 'transport')
                    @php $filterTransporters = \App\Models\Transport::whereNotNull('transport_name')->distinct()->orderBy('transport_name')->pluck('transport_name'); @endphp
                    <select name="transport_name" style="padding:7px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;height:38px;min-width:170px;">
                        <option value="">All Transporters</option>
                        @foreach($filterTransporters as $tn)
                            <option value="{{ $tn }}" @selected(request('transport_name') === $tn)>{{ $tn }}</option>
                        @endforeach
                    </select>
                @elseif($tab === 'investors')
                    @php $filterInvestors = \App\Models\Investor::orderBy('name')->get(['id', 'name']); @endphp
                    <select name="investor_id" style="padding:7px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;height:38px;min-width:170px;">
                        <option value="">All Investors</option>
                        @foreach($filterInvestors as $inv)
                            <option value="{{ $inv->id }}" @selected(request('investor_id') == $inv->id)>{{ $inv->name }}</option>
                        @endforeach
                    </select>
                @elseif(in_array($tab, ['deposits', 'shipping_lines'], true))
                    @php $filterLines = \App\Models\ShippingLine::orderBy('name')->get(['id', 'name']); @endphp
                    <select name="shipping_line_id" style="padding:7px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;height:38px;min-width:170px;">
                        <option value="">All Shipping Lines</option>
                        @foreach($filterLines as $sl)
                            <option value="{{ $sl->id }}" @selected(request('shipping_line_id') == $sl->id)>{{ $sl->name }}</option>
                        @endforeach
                    </select>
                @elseif(in_array($tab, ['activity', 'sheet', 'loading', 'gate_out', 'custom_expenses', 'customers', 'jobs', 'clearance', 'port'], true))
                    @php $filterCustomers = $customers ?? \App\Models\Customer::orderBy('name')->get(['id', 'name']); @endphp
                    <select name="customer_id" style="padding:7px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;height:38px;min-width:170px;">
                        <option value="">All Customers</option>
                        @foreach($filterCustomers as $c)
                            <option value="{{ $c->id }}" @selected(request('customer_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                @endif
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name / no..." style="padding:7px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;height:38px;min-width:190px;">
                @if($tab === 'gate_out')
                    <select name="go_status">
                        <option value="all" @selected(request('go_status', 'all') === 'all')>All Status (Gate Out + Pending)</option>
                        <option value="gated_out" @selected(request('go_status') === 'gated_out')>Gate Out Completed Only</option>
                        <option value="pending" @selected(request('go_status') === 'pending')>Remaining / Pending Only</option>
                    </select>
                @endif
                <input type="date" name="from" value="{{ request('from') }}" title="From Date">
                <input type="date" name="to" value="{{ request('to') }}" title="To Date">
                <button type="submit" class="btn btn-dark">Filter</button>
                @if(request('q') || request('from') || request('to') || request('customer_id'))
                    <a href="{{ route('reports', ['tab' => $tab]) }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    {{-- ============ CUSTOM EXPENSES (A/O, P/A, D/C, OTHER) ============ --}}
    @if($tab === 'custom_expenses')
        <div class="stat-row">
            <div class="stat"><div class="label">Total A/O</div><div class="value">{{ pkr($customExpenseOrders->sum('custom_expense_ao')) }}</div></div>
            <div class="stat"><div class="label">Total P/A</div><div class="value">{{ pkr($customExpenseOrders->sum('custom_expense_pa')) }}</div></div>
            <div class="stat"><div class="label">Total D/C</div><div class="value">{{ pkr($customExpenseOrders->sum('custom_expense_dc')) }}</div></div>
            <div class="stat"><div class="label">Total Other</div><div class="value">{{ pkr($customExpenseOrders->sum('custom_expense_other')) }}</div></div>
            <div class="stat"><div class="label">Grand Total</div><div class="value v-red">{{ pkr($customExpenseOrders->sum('custom_expense')) }}</div></div>
        </div>
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'expenses']) Custom Expense Breakdown (A/O, P/A, D/C, Other)</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Job #</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th class="text-end">A/O</th>
                            <th class="text-end">P/A</th>
                            <th class="text-end">D/C</th>
                            <th class="text-end">Other</th>
                            <th class="text-end">Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($customExpenseOrders as $ce)
                            <tr>
                                <td><strong>{{ $ce->order_no }}</strong></td>
                                <td>{{ $ce->customer->name ?? '-' }}</td>
                                <td>{{ $ce->order_date ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($ce->custom_expense_ao ?? 0) }}</td>
                                <td class="text-end num">{{ pkr($ce->custom_expense_pa ?? 0) }}</td>
                                <td class="text-end num">{{ pkr($ce->custom_expense_dc ?? 0) }}</td>
                                <td class="text-end num">{{ pkr($ce->custom_expense_other ?? 0) }}</td>
                                <td class="text-end num"><strong>{{ pkr($ce->custom_expense ?? 0) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Koi custom expense record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ LOADING REPORT ============ --}}
    @if($tab === 'loading')
        <div class="card">
            <div class="card-head" style="display:flex;justify-content:space-between;align-items:center;">
                <div class="card-title">@include('partials.icon', ['name' => 'transport']) Loading Report</div>
                <button type="button" class="btn btn-primary btn-sm no-print" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl" style="font-size:12px;border-collapse:collapse;">
                        <thead>
                        <tr>
                            <th>JOB #</th>
                            <th>CUSTOMER</th>
                            <th>CONTAINER #</th>
                            <th>MARKA</th>
                            <th>VEHICLE #</th>
                            <th>LOADING DATE</th>
                            <th>ARRIVAL AT PORT</th>
                            <th>FREE DAYS</th>
                            <th>DETENTION START</th>
                            <th>GD WEIGHT</th>
                            <th>DESCRIPTION</th>
                            <th>NO. OF CONT</th>
                            <th>TRANSPORTER</th>
                            <th>BORDER AGENT</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php $loadingRowCount = 0; @endphp
                        @forelse($loadingOrders as $lo)
                            @php
                                $cList = array_values(array_filter(array_map('trim', explode(',', (string) $lo->container_no))));
                                $portContainers = $lo->portEntries->pluck('container_no')->map(fn ($c) => trim((string) $c))->filter()->values()->all();
                                $allContainers = !empty($cList) ? $cList : $portContainers;
                                $trList = $lo->transports->values();
                                $subCount = max(1, count($allContainers), $trList->count());
                                $detentionDate = ($lo->vessel_eta && $lo->free_days)
                                    ? \Carbon\Carbon::parse($lo->vessel_eta)->addDays((int) $lo->free_days)->format('Y-m-d')
                                    : '-';
                            @endphp
                            @for($idx = 0; $idx < $subCount; $idx++)
                                @php
                                    $loadingRowCount++;
                                    $tr = $trList->get($idx);
                                    $rowContainer = $allContainers[$idx] ?? '';
                                    if ($rowContainer === '' && $tr && preg_match('/Container:\s*([^|]+)/i', (string) $tr->notes, $cm)) {
                                        $rowContainer = trim($cm[1]);
                                    }
                                    $vehNo = $tr?->vehicle?->vehicle_no ?: '-';
                                    $drvName = ($tr && $tr->driver_name && $tr->driver_name !== 'TBD') ? $tr->driver_name : '';
                                @endphp
                                <tr>
                                    <td><a class="link" href="{{ route('job-orders.show', $lo) }}"><strong>{{ $lo->order_no }}</strong></a></td>
                                    <td>{{ $lo->customer->name ?? '-' }}</td>
                                    <td><strong>{{ $rowContainer ?: '-' }}</strong></td>
                                    <td>{{ strtoupper($lo->marka ?: ($lo->customer->name ?? '-')) }}</td>
                                    <td>
                                        <strong>{{ $vehNo }}</strong>
                                        @if($drvName)<br><span style="color:#334155;font-size:11px;">{{ $drvName }}</span>@endif
                                        @if($tr && $tr->driver_phone)<br><span style="color:#64748b;font-size:11px;">{{ $tr->driver_phone }}</span>@endif
                                    </td>
                                    <td class="nowrap">{{ $tr?->trip_date ? fmt_date($tr->trip_date) : ($lo->delivery_date ? fmt_date($lo->delivery_date) : '-') }}</td>
                                    <td class="nowrap">{{ $lo->vessel_eta ? fmt_date($lo->vessel_eta) : '-' }}</td>
                                    <td>{{ $lo->free_days ? $lo->free_days . ' DAYS' : '-' }}</td>
                                    <td class="nowrap">{{ $detentionDate }}</td>
                                    <td>{{ $lo->gd_weight ?: '-' }}</td>
                                    <td>{{ strtoupper($lo->commodity ?: ($lo->description ?: '-')) }}</td>
                                    <td>{{ '1X' . ($lo->size ?: '40') }} {{ $subCount === 1 && $lo->no_of_packages ? 'STC ' . $lo->no_of_packages . ' PKGS' : '' }}</td>
                                    <td>{{ strtoupper($tr?->transport_name ?: ($lo->transports->first()?->transport_name ?? '-')) }}</td>
                                    <td>{{ strtoupper($lo->border_agent ?: '-') }}</td>
                                </tr>
                            @endfor
                        @empty
                            <tr><td colspan="14" class="empty-row">Koi loading record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ TRACKING SHEET (EXCEL STYLE) ============ --}}
    @if($tab === 'sheet')
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'job']) Job Tracking Sheet (Green = Gate Out / Loading, Yellow = Release OK / In Progress, White = Pending)</div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl" style="font-size:12px;border-collapse:collapse;">
                        <thead>
                        <tr style="background:#f59e0b;color:#111827;">
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">JOB NO</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">BL / CONT</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">CONT NO</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">MARKA</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">LINE</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">DOC RCVD</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">ETA</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">REMARKS / BONDED</th>
                            <th style="background:#f59e0b;color:#111827;border:1px solid #d97706;">DESTINATION</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($sheetOrders as $so)
                            @php
                                $tr = $so->transports->first();
                                $line = $so->deposits->first()?->shippingLine?->name ?? ($so->vessel_name ?: '-');
                                $isGreen = !empty($so->delivery_date) || $so->status === 'completed' || ($tr?->status === 'gate_out');
                                $isYellow = !$isGreen && (($so->release_order_status ?? 'pending') === 'cleared' || ($so->gd_status ?? 'pending') === 'cleared');
                                $rowBg = $isGreen ? '#bbf7d0' : ($isYellow ? '#fef08a' : '#ffffff');
                                $remarks = [];
                                if (($so->release_order_status ?? 'pending') === 'cleared') $remarks[] = 'RELEASE OK';
                                else $remarks[] = 'RELEASE BALANCE';
                                if (($so->gd_status ?? 'pending') === 'cleared') $remarks[] = 'GD CLEARED';
                                if ($isGreen) $remarks[] = 'GATE OUT / LOADING';
                                if ($tr && $tr->transport_name) $remarks[] = 'TRANSPORTER: ' . strtoupper($tr->transport_name);
                                if ($so->gd_remarks) $remarks[] = strtoupper($so->gd_remarks);
                            @endphp
                            <tr style="background:{{ $rowBg }};">
                                <td style="border:1px solid #cbd5e1;font-weight:700;">{{ $so->order_no }}</td>
                                <td style="border:1px solid #cbd5e1;">{{ $so->bl_no ?: '-' }}</td>
                                <td style="border:1px solid #cbd5e1;">{{ $so->container_no ?: '-' }}</td>
                                <td style="border:1px solid #cbd5e1;font-weight:600;">{{ strtoupper($so->customer->name ?? ($so->consignee_name ?? '-')) }}</td>
                                <td style="border:1px solid #cbd5e1;">{{ strtoupper($line) }}</td>
                                <td style="border:1px solid #cbd5e1;">{{ $so->document_received_date ?: '-' }}</td>
                                <td style="border:1px solid #cbd5e1;">{{ $so->vessel_eta ?: '-' }}</td>
                                <td style="border:1px solid #cbd5e1;font-weight:600;">{{ implode(' / ', $remarks) }}</td>
                                <td style="border:1px solid #cbd5e1;font-weight:700;">{{ strtoupper($tr->to_location ?? '-') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ GATE OUT & PENDING ============ --}}
    @if($tab === 'gate_out')
        @if(!empty($selectedCustomer))
            <div class="card" style="margin-bottom:12px;border-left:4px solid #0f766e;">
                <div class="card-body" style="display:flex;justify-content:space-between;align-items:center;padding:10px 16px;">
                    <div>
                        <strong>Customer Report:</strong> {{ $selectedCustomer->name }}
                        @if(($goStatus ?? 'all') !== 'all')
                            &nbsp;|&nbsp; <strong>Status:</strong> {{ $goStatus === 'gated_out' ? 'Gate Out Completed' : 'Remaining / Pending' }}
                        @endif
                    </div>
                    <button type="button" class="btn btn-primary btn-sm no-print" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print Customer Report</button>
                </div>
            </div>
        @endif
        <div class="stat-row">
            <div class="stat"><div class="label">Total Active Jobs</div><div class="value">{{ $gatedOutOrders->count() + $remainingOrders->count() }}</div></div>
            <div class="stat"><div class="label">Gate Out Completed</div><div class="value v-green">{{ $gatedOutOrders->count() }}</div></div>
            <div class="stat"><div class="label">Remaining (Pending)</div><div class="value v-red">{{ $remainingOrders->count() }}</div></div>
        </div>

        <div class="card" style="margin-bottom:16px">
            <div class="card-head"><div class="card-title" style="color:#059669;">@include('partials.icon', ['name' => 'check']) Gate Out Completed (Customer-wise)</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Job #</th>
                            <th>BL / Container</th>
                            <th>Route / Port</th>
                            <th>Gate Out Date</th>
                            <th class="text-end">Amount</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($gatedOutOrders as $go)
                            @php $tr = $go->transports->first(); @endphp
                            <tr>
                                <td><strong>{{ $go->customer->name ?? '-' }}</strong></td>
                                <td>{{ $go->order_no }}</td>
                                <td>{{ $go->bl_no ?: '-' }} / {{ $go->container_no ?: '-' }}</td>
                                <td>{{ $tr ? ($tr->from_location . ' → ' . $tr->to_location) : ($go->portEntries->first()->port_name ?? '-') }}</td>
                                <td><span style="color:#059669;font-weight:700;">{{ $go->delivery_date ?: 'Completed' }}</span></td>
                                <td class="text-end num">{{ pkr($go->total_amount ?? 0) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('job-orders.show', $go) }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Abhi koi job gate out nahi hui.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title" style="color:#dc2626;">@include('partials.icon', ['name' => 'activity']) Remaining Jobs — Kahan Pending Hai</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Job #</th>
                            <th>BL / Container</th>
                            <th>Order Date</th>
                            <th>Kahan Pending Hai (Pending Stages)</th>
                            <th class="text-end">Amount</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($remainingOrders as $ro)
                            @php
                                $pendingAt = [];
                                if (empty($ro->document_received_date)) $pendingAt[] = 'Doc Pending';
                                if (($ro->release_order_status ?? 'pending') !== 'cleared') $pendingAt[] = 'RO Pending';
                                if (($ro->gd_status ?? 'pending') !== 'cleared') $pendingAt[] = 'GD: ' . ucfirst($ro->gd_status ?? 'pending');
                                if (($ro->do_status ?? 'pending') !== 'received') $pendingAt[] = 'DO Pending';
                                if (empty($pendingAt)) $pendingAt[] = 'Transport / Gate Out Pending';
                            @endphp
                            <tr>
                                <td><strong>{{ $ro->customer->name ?? '-' }}</strong></td>
                                <td>{{ $ro->order_no }}</td>
                                <td>{{ $ro->bl_no ?: '-' }} / {{ $ro->container_no ?: '-' }}</td>
                                <td>{{ $ro->order_date ?: '-' }}</td>
                                <td>
                                    @foreach($pendingAt as $stage)
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#fee2e2;color:#991b1b;font-size:11px;font-weight:600;margin:1px 2px;">{{ $stage }}</span>
                                    @endforeach
                                </td>
                                <td class="text-end num">{{ pkr($ro->total_amount ?? 0) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('job-orders.show', $ro) }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Tamam jobs gate out ho chuki hain!</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ ALL-IN-ONE ACTIVITY ============ --}}
    @if($tab === 'activity')
        @php
            $totAssessable = $activityOrders->sum('assessable_value');
            $totInsurance = $activityOrders->sum('insurance');
            $totDoPayment = $activityOrders->sum('do_payment_amount');
            $totJobExpenses = $activityOrders->sum(fn ($o) => $o->totalCost() + (float) ($o->insurance ?? 0) + (float) ($o->duty ?? 0));
        @endphp
        <div class="stat-row">
            <div class="stat"><div class="label">Total Jobs</div><div class="value">{{ $activityOrders->count() }}</div></div>
            <div class="stat"><div class="label">Assessment Value</div><div class="value">{{ pkr($totAssessable) }}</div></div>
            <div class="stat"><div class="label">Insurance Paid</div><div class="value v-gold">{{ pkr($totInsurance) }}</div></div>
            <div class="stat"><div class="label">DO Payments</div><div class="value">{{ pkr($totDoPayment) }}</div></div>
            <div class="stat"><div class="label">Total Job Cost</div><div class="value v-red">{{ pkr($totJobExpenses) }}</div></div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'job']) All-in-One Job Activity &amp; Expense Detail</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl" style="font-size:12px;">
                        <thead>
                        <tr>
                            <th>Job # / Customer</th>
                            <th>Doc Received</th>
                            <th>Vessel ETA</th>
                            <th>Release Order</th>
                            <th>GD Status</th>
                            <th class="text-end">Assessment </th>
                            <th>Insurance</th>
                            <th>DO Status / Amt</th>
                            <th>Transport &amp; Route</th>
                            <th>Port / Gate Out</th>
                            <th class="text-end">Total Expense</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($activityOrders as $ao)
                            @php
                                $tr = $ao->transports->first();
                                $pt = $ao->portEntries->first();
                                $jobTotalExp = $ao->totalCost() + (float) ($ao->insurance ?? 0) + (float) ($ao->duty ?? 0);
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $ao->order_no }}</strong><br>
                                    <span style="color:#64748b;">{{ $ao->customer->name ?? '-' }}</span><br>
                                    <span style="font-size:11px;color:#0f766e;">Container: {{ $ao->container_no ?: ($ao->deposits->first()?->container_no ?: '-') }}</span>
                                </td>
                                <td>
                                    @if($ao->document_received_date)
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#dcfce7;color:#166534;font-weight:700;">&#10003; Received</span><br>
                                        <span style="font-size:11px;color:#475569;">{{ $ao->document_received_date }}</span>
                                        <form method="POST" action="{{ route('reports.activity-status') }}" class="no-print" style="margin-top:3px;">
                                            @csrf
                                            <input type="hidden" name="job_order_id" value="{{ $ao->id }}">
                                            <input type="hidden" name="field" value="doc_received">
                                            <input type="hidden" name="value" value="pending">
                                            <button type="submit" style="font-size:10px;padding:1px 6px;border:1px solid #cbd5e1;border-radius:4px;background:#fff;cursor:pointer;">Set Pending</button>
                                        </form>
                                    @else
                                        @php $docLate = $ao->vessel_eta && $ao->vessel_eta <= now()->toDateString(); @endphp
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:{{ $docLate ? '#fee2e2' : '#fef3c7' }};color:{{ $docLate ? '#991b1b' : '#92400e' }};font-weight:700;">
                                            {{ $docLate ? 'Late / Pending' : 'Pending' }}
                                        </span>
                                        <form method="POST" action="{{ route('reports.activity-status') }}" class="no-print" style="margin-top:3px;">
                                            @csrf
                                            <input type="hidden" name="job_order_id" value="{{ $ao->id }}">
                                            <input type="hidden" name="field" value="doc_received">
                                            <input type="hidden" name="value" value="received">
                                            <button type="submit" style="font-size:10px;padding:1px 6px;border:1px solid #16a34a;border-radius:4px;background:#dcfce7;color:#166534;font-weight:600;cursor:pointer;">Mark Received</button>
                                        </form>
                                    @endif
                                </td>
                                <td>{{ $ao->vessel_eta ?: '-' }}</td>
                                <td>
                                    @php
                                        $roCleared = ($ao->release_order_status ?? 'pending') === 'cleared';
                                        $roLate = !$roCleared && $ao->release_order_date && $ao->release_order_date <= now()->toDateString();
                                    @endphp
                                    @if($roCleared)
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#dcfce7;color:#166534;font-weight:700;">&#10003; Cleared</span>
                                    @elseif($roLate)
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#fee2e2;color:#991b1b;font-weight:700;">Late</span>
                                    @else
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#fef3c7;color:#92400e;font-weight:600;">Expected</span>
                                    @endif
                                    <br><span style="font-size:11px;color:#475569;">{{ $ao->release_order_date ?: '-' }}</span>
                                    <form method="POST" action="{{ route('reports.activity-status') }}" class="no-print" style="margin-top:3px;">
                                        @csrf
                                        <input type="hidden" name="job_order_id" value="{{ $ao->id }}">
                                        <input type="hidden" name="field" value="release_order_status">
                                        <input type="hidden" name="value" value="{{ $roCleared ? 'pending' : 'cleared' }}">
                                        <button type="submit" style="font-size:10px;padding:1px 6px;border:1px solid {{ $roCleared ? '#cbd5e1' : '#16a34a' }};border-radius:4px;background:{{ $roCleared ? '#fff' : '#dcfce7' }};color:{{ $roCleared ? '#334155' : '#166534' }};cursor:pointer;">
                                            {{ $roCleared ? 'Set Pending' : 'Mark Cleared' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    @if(($ao->gd_status ?? 'pending') === 'cleared')
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#dcfce7;color:#166534;font-weight:700;">&#9873; Cleared</span>
                                    @else
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#fef3c7;color:#92400e;font-weight:600;">{{ ucfirst($ao->gd_status ?? 'pending') }}</span>
                                    @endif
                                    <form method="POST" action="{{ route('reports.activity-status') }}" class="no-print" style="margin-top:3px;">
                                        @csrf
                                        <input type="hidden" name="job_order_id" value="{{ $ao->id }}">
                                        <input type="hidden" name="field" value="gd_status">
                                        <select name="value" onchange="this.form.submit()" style="font-size:10px;padding:1px 4px;border:1px solid #cbd5e1;border-radius:4px;">
                                            @foreach(['pending', 'filed', 'scanning', 'examination', 'cleared', 'hold'] as $gs)
                                                <option value="{{ $gs }}" @selected(($ao->gd_status ?? 'pending') === $gs)>{{ ucfirst($gs) }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="text-end num">{{ pkr($ao->assessable_value ?? 0) }}</td>
                                <td>
                                    {{ $ao->insurance_company ?: '-' }}<br>
                                    <span class="num">{{ pkr($ao->insurance ?? 0) }}</span>
                                </td>
                                <td>
                                    @php $doCleared = ($ao->do_status ?? 'pending') === 'received'; @endphp
                                    @if($doCleared)
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#dcfce7;color:#166534;font-weight:700;">&#10003; Received</span>
                                    @else
                                        <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#fee2e2;color:#991b1b;font-weight:700;">Pending (Reh Gaya)</span>
                                    @endif
                                    <br><span class="num">{{ pkr($ao->do_payment_amount ?? 0) }}</span>
                                    <form method="POST" action="{{ route('reports.activity-status') }}" class="no-print" style="margin-top:3px;">
                                        @csrf
                                        <input type="hidden" name="job_order_id" value="{{ $ao->id }}">
                                        <input type="hidden" name="field" value="do_status">
                                        <input type="hidden" name="value" value="{{ $doCleared ? 'pending' : 'received' }}">
                                        <button type="submit" style="font-size:10px;padding:1px 6px;border:1px solid {{ $doCleared ? '#cbd5e1' : '#16a34a' }};border-radius:4px;background:{{ $doCleared ? '#fff' : '#dcfce7' }};color:{{ $doCleared ? '#334155' : '#166534' }};cursor:pointer;">
                                            {{ $doCleared ? 'Set Pending' : 'Mark Received' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    @if($tr)
                                        <strong>{{ $tr->transport_name ?: 'Direct' }}</strong><br>
                                        <span style="color:#64748b;">{{ $tr->from_location ?: '-' }} &rarr; {{ $tr->to_location ?: '-' }}</span><br>
                                        <span class="num">{{ pkr($ao->transportCost()) }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    {{ $pt ? ($pt->port_name . ' (' . ($pt->entry_date ?: '-') . ')') : '-' }}<br>
                                    <span style="color:#64748b;">Gate Out: {{ $ao->delivery_date ?: '-' }}</span>
                                </td>
                                <td class="text-end num"><strong>{{ pkr($jobTotalExp) }}</strong></td>
                                <td class="no-print">
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.show', $ao) }}">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="empty-row">Koi record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ INSURANCE LEDGER ============ --}}
    @if($tab === 'insurance')
        <div class="card" style="margin-bottom:16px">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'chart']) Insurance Company-wise Ledger</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Insurance Company</th>
                            <th class="text-center">Jobs</th>
                            <th class="text-end">Total Assessment Value</th>
                            <th class="text-end">Total Insurance</th>
                            <th class="text-end">Commission Payable</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($insuranceByCompany as $ic)
                            <tr>
                                <td><strong>{{ $ic['company'] }}</strong></td>
                                <td class="text-center">{{ $ic['jobs'] }}</td>
                                <td class="text-end num">{{ pkr($ic['assessable_value']) }}</td>
                                <td class="text-end num"><strong>{{ pkr($ic['total_insurance']) }}</strong></td>
                                <td class="text-end num" style="color:#0f766e;"><strong>{{ pkr($ic['total_commission'] ?? 0) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-row">Koi insurance record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'job']) Job-wise Insurance Detail</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Job #</th>
                            <th>Customer</th>
                            <th>Insurance Company</th>
                            <th>Date</th>
                            <th class="text-end">Assessment Value</th>
                            <th class="text-end">Insurance Amount</th>
                            <th class="text-center">Comm %</th>
                            <th class="text-end">Commission Payable</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($insuranceOrders as $io)
                            <tr>
                                <td><strong>{{ $io->order_no }}</strong></td>
                                <td>{{ $io->customer->name ?? '-' }}</td>
                                <td>{{ $io->insurance_company ?: '-' }}</td>
                                <td>{{ $io->order_date ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($io->assessable_value ?? 0) }}</td>
                                <td class="text-end num"><strong>{{ pkr($io->insurance ?? 0) }}</strong></td>
                                <td class="text-center num">{{ number_format($io->insurance_commission_percent ?? 0, 2) }}%</td>
                                <td class="text-end num" style="color:#0f766e;"><strong>{{ pkr($io->insurance_commission_amount ?? 0) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-row">Koi record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ SECURITY DEPOSITS ============ --}}
    @if($tab === 'deposits')
        @php
            $totDep = $deposits->sum('deposit_amount');
            $totRef = $deposits->sum('refund_amount');
            $totOut = $deposits->sum(fn ($d) => $d->outstanding());
            $totDed = $deposits->sum(fn ($d) => $d->deduction());
        @endphp
        <div class="stat-row">
            <div class="stat"><div class="label">Total Deposited</div><div class="value">{{ pkr($totDep) }}</div></div>
            <div class="stat"><div class="label">Refunded</div><div class="value v-green">{{ pkr($totRef) }}</div></div>
            <div class="stat"><div class="label">Outstanding</div><div class="value v-red">{{ pkr($totOut) }}</div></div>
            <div class="stat"><div class="label">Deducted</div><div class="value v-gold">{{ pkr($totDed) }}</div></div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'lines']) Shipping Line wise Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Shipping Line</th>
                            <th class="text-center">Containers</th>
                            <th class="text-center">Pending / Partial</th>
                            <th class="text-end">Deposited</th>
                            <th class="text-end">Refunded</th>
                            <th class="text-end">Outstanding</th>
                            <th class="text-end">Deducted</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($byLine as $row)
                            <tr>
                                <td class="strong">{{ $row['name'] }}</td>
                                <td class="text-center">{{ $row['count'] }}</td>
                                <td class="text-center">{{ $row['pending_count'] }}</td>
                                <td class="text-end num">{{ pkr($row['deposited']) }}</td>
                                <td class="text-end num v-green">{{ pkr($row['refunded']) }}</td>
                                <td class="text-end num strong {{ $row['outstanding'] > 0 ? 'v-red' : '' }}">{{ pkr($row['outstanding']) }}</td>
                                <td class="text-end num v-gold">{{ pkr($row['deducted']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Koi deposit record nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($byLine->count())
                            <tfoot>
                            <tr>
                                <td colspan="3">Total</td>
                                <td class="text-end num">{{ pkr($totDep) }}</td>
                                <td class="text-end num">{{ pkr($totRef) }}</td>
                                <td class="text-end num">{{ pkr($totOut) }}</td>
                                <td class="text-end num">{{ pkr($totDed) }}</td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        @php
            $byInvestor = $deposits->where('paid_by', 'investor')->whereNotNull('investor_id')->groupBy('investor_id');
        @endphp
        @if($byInvestor->count())
            <div class="card" style="margin-bottom:16px">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'investors']) Investor wise Security Deposits</div></div>
                <div class="card-body table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Investor</th>
                            <th class="text-center">Deposits</th>
                            <th class="text-end">Total Paid</th>
                            <th class="text-end">Commission</th>
                            <th class="text-end">Refunded</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($byInvestor as $group)
                            @php $inv = $group->first()->investor; @endphp
                            <tr>
                                <td><a class="link" href="{{ route('investors.show', $inv) }}">{{ $inv->name ?? 'Investor' }}</a></td>
                                <td class="text-center">{{ $group->count() }}</td>
                                <td class="text-end num">{{ pkr($group->sum('deposit_amount')) }}</td>
                                <td class="text-end num">{{ pkr($group->sum('investor_commission_amount')) }}</td>
                                <td class="text-end num" style="color:#059669">{{ pkr($group->sum('refund_amount')) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'deposits']) Outstanding Deposits (Pending / Partial)</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Deposit No.</th>
                            <th>Shipping Line</th>
                            <th>Container</th>
                            <th>Customer</th>
                            <th class="text-end">Deposit</th>
                            <th>Deposit Date</th>
                            <th>Empty Return</th>
                            <th class="text-end">Outstanding</th>
                            <th>Status</th>
                            <th class="no-print">Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($open as $d)
                            <tr>
                                <td><a class="link" href="{{ route('deposits.show', $d) }}">{{ $d->deposit_no }}</a></td>
                                <td>{{ $d->shippingLine->name ?? '-' }}</td>
                                <td class="strong">{{ $d->container_no }}</td>
                                <td>{{ $d->jobOrder->customer->name ?? '-' }}</td>
                                <td class="text-end num">{{ pkr($d->deposit_amount) }}</td>
                                <td class="nowrap">{{ fmt_date($d->deposit_date) }}</td>
                                <td class="nowrap">{{ $d->empty_return_date ? fmt_date($d->empty_return_date) : '-' }}</td>
                                <td class="text-end num strong v-red">{{ pkr($d->outstanding()) }}</td>
                                <td>{!! status_badge($d->status) !!}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('deposits.print', $d) }}" target="_blank">@include('partials.icon', ['name' => 'print']) Invoice</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Zabardast! Koi deposit pending nahi hai.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ SHIPPING LINES ============ --}}
    @if($tab === 'shipping_lines')
        <div class="stat-row">
            <div class="stat"><div class="label">Total Entries</div><div class="value">{{ $shippingLineDeposits->count() }}</div></div>
            <div class="stat"><div class="label">Total Deposit Paid</div><div class="value v-blue">{{ pkr($shippingLineDeposits->sum('deposit_amount')) }}</div></div>
            <div class="stat"><div class="label">Total Refunded</div><div class="value v-green">{{ pkr($shippingLineDeposits->sum('refund_amount')) }}</div></div>
            <div class="stat"><div class="label">Outstanding</div><div class="value v-red">{{ pkr($shippingLineDeposits->sum(fn($d) => $d->outstanding())) }}</div></div>
        </div>
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'deposits']) Shipping Line-wise Payments &amp; Deposits</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Shipping Line</th>
                            <th>Job Order</th>
                            <th>Customer</th>
                            <th>Container No.</th>
                            <th class="text-end">Deposit Paid</th>
                            <th class="text-end">DO Payment</th>
                            <th class="text-end">Refunded</th>
                            <th class="text-end">Outstanding</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($shippingLineDeposits as $d)
                            <tr>
                                <td class="nowrap">{{ fmt_date($d->deposit_date) }}</td>
                                <td class="strong">{{ $d->shippingLine->name ?? '-' }}</td>
                                <td>@if($d->jobOrder)<a class="link" href="{{ route('job-orders.show', $d->jobOrder) }}">{{ $d->jobOrder->order_no }}</a>@else - @endif</td>
                                <td>{{ $d->jobOrder?->customer?->name ?? '-' }}</td>
                                <td>{{ $d->container_no ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($d->deposit_amount) }}</td>
                                <td class="text-end num">{{ pkr($d->jobOrder?->do_payment_amount ?? 0) }}</td>
                                <td class="text-end num v-green">{{ pkr($d->refund_amount) }}</td>
                                <td class="text-end num strong {{ $d->outstanding() > 0 ? 'v-red' : 'v-green' }}">{{ pkr($d->outstanding()) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi shipping line record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ CUSTOMERS ============ --}}
    @if($tab === 'customers')
        @if($ledgerCustomer)
            <div class="card" style="margin-bottom:16px">
                <div class="card-head">
                    <div class="card-title">@include('partials.icon', ['name' => 'customers']) {{ $ledgerCustomer->name }} – Customer Ledger</div>
                    <a class="btn btn-outline btn-sm no-print" href="{{ route('reports', ['tab' => 'customers']) }}">Clear</a>
                </div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Doc No.</th>
                                <th>Particulars</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Credit</th>
                                <th class="text-end">Balance</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($ledgerEntries as $entry)
                                <tr>
                                    <td class="muted">{{ $loop->iteration }}</td>
                                    <td class="nowrap">{{ fmt_date($entry['date']) }}</td>
                                    <td class="strong nowrap">{{ $entry['doc'] }}</td>
                                    <td>{{ $entry['particulars'] }}</td>
                                    <td class="text-end num">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}</td>
                                    <td class="text-end num v-green">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}</td>
                                    <td class="text-end num strong {{ $entry['balance'] > 0 ? 'v-red' : ($entry['balance'] < 0 ? 'v-blue' : '') }}">{{ number_format($entry['balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="empty-row">Is customer ke liye koi ledger entry nahi.</td></tr>
                            @endforelse
                            </tbody>
                            <tfoot>
                            <tr>
                                <td colspan="4" class="text-end strong">Totals</td>
                                <td class="text-end num strong">{{ number_format($ledgerTotals['totalDebit'], 2) }}</td>
                                <td class="text-end num strong">{{ number_format($ledgerTotals['totalCredit'], 2) }}</td>
                                <td class="text-end num strong {{ $ledgerTotals['balance'] > 0 ? 'v-red' : ($ledgerTotals['balance'] < 0 ? 'v-blue' : '') }}">{{ number_format($ledgerTotals['balance'], 2) }}</td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endif
        @php $tb = $customers->sum('billed'); $tr = $customers->sum('received'); @endphp
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'customers']) Customer Ledger Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Company</th>
                            <th>Phone</th>
                            <th class="text-end">Billed</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Balance</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($customers as $c)
                            @php $bal = (float) $c->billed - (float) $c->received; @endphp
                            <tr>
                                <td><a class="link" href="{{ route('customers.show', $c) }}">{{ $c->name }}</a></td>
                                <td>{{ $c->company ?: '-' }}</td>
                                <td>{{ $c->phone ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($c->billed) }}</td>
                                <td class="text-end num v-green">{{ pkr($c->received) }}</td>
                                <td class="text-end num strong {{ $bal > 0 ? 'v-red' : ($bal < 0 ? 'v-blue' : '') }}">{{ pkr($bal) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('reports', ['tab' => 'customers', 'customer_id' => $c->id]) }}">Ledger</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Koi customer nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($customers->count())
                            <tfoot>
                            <tr>
                                <td colspan="3">Total</td>
                                <td class="text-end num">{{ pkr($tb) }}</td>
                                <td class="text-end num">{{ pkr($tr) }}</td>
                                <td class="text-end num">{{ pkr($tb - $tr) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ JOB ORDERS PROFIT / LOSS ============ --}}
    @if($tab === 'jobs')
        @php
            $rRev = 0; $rRec = 0; $rTrans = 0; $rPort = 0; $rExp = 0; $rCost = 0; $rProfit = 0;
            $jobRows = $orders->map(function ($o) use (&$rRev, &$rRec, &$rTrans, &$rPort, &$rExp, &$rCost, &$rProfit) {
                $billGrand = (float) ($o->bill_data['grand_total'] ?? 0);
                $billed = $billGrand > 0 ? $billGrand : (float) $o->total_amount;
                $received = (float) $o->vouchers->where('type', 'receipt')->sum('amount');
                $tCost = (float) $o->transports->where('status', '!=', 'cancelled')->sum(fn ($t) => (float) $t->fare_amount + (float) $t->diesel_amount + (float) $t->other_expense);
                $pCost = (float) $o->portEntries->sum('charges');
                $eCost = (float) $o->expenses->sum('amount');
                $totalCost = $tCost + $pCost + $eCost;
                $profit = $o->status === 'cancelled' ? 0 : ($billed - $totalCost);
                if ($o->status !== 'cancelled') {
                    $rRev += $billed; $rRec += $received; $rTrans += $tCost; $rPort += $pCost; $rExp += $eCost; $rCost += $totalCost; $rProfit += $profit;
                }
                return compact('o', 'billed', 'received', 'tCost', 'pCost', 'eCost', 'totalCost', 'profit');
            });
        @endphp
        <div class="stat-row">
            <div class="stat"><div class="label">Total Party Billed</div><div class="value v-blue">{{ pkr($rRev) }}</div></div>
            <div class="stat"><div class="label">Total Received</div><div class="value v-green">{{ pkr($rRec) }}</div></div>
            <div class="stat"><div class="label">Total Our Expenses / Cost</div><div class="value v-red">{{ pkr($rCost) }}</div></div>
            <div class="stat"><div class="label">Net Profit / Loss</div><div class="value {{ $rProfit < 0 ? 'v-red' : 'v-green' }}">{{ pkr($rProfit) }}</div></div>
        </div>
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'job']) Job Order wise Bill, Expenses &amp; Profit / Loss</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>Customer</th>
                            <th class="text-end">Party Billed</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Transport</th>
                            <th class="text-end">Port</th>
                            <th class="text-end">Expenses</th>
                            <th class="text-end">Total Cost</th>
                            <th class="text-end">Profit / Loss</th>
                            <th>Status</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($jobRows as $row)
                            @php extract($row); @endphp
                            <tr>
                                <td><a class="link" href="{{ route('job-orders.show', $o) }}">{{ $o->order_no }}</a></td>
                                <td>{{ $o->customer->name ?? '-' }}</td>
                                <td class="text-end num strong">{{ pkr($billed) }}</td>
                                <td class="text-end num v-green">{{ pkr($received) }}</td>
                                <td class="text-end num">{{ pkr($tCost) }}</td>
                                <td class="text-end num">{{ pkr($pCost) }}</td>
                                <td class="text-end num">{{ pkr($eCost) }}</td>
                                <td class="text-end num v-red">{{ pkr($totalCost) }}</td>
                                <td class="text-end num strong {{ $profit < 0 ? 'v-red' : 'v-green' }}">{{ pkr($profit) }}</td>
                                <td>
                                    @if($o->transports->first()?->status === 'gate_out')
                                        <span class="badge badge-green">Gate Out</span>
                                    @else
                                        {!! status_badge($o->status) !!}
                                    @endif
                                </td>
                                <td class="no-print" style="display:flex;gap:6px;">
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.show', $o) }}">View</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.bill', $o) }}">Bill</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.print', $o) }}">@include('partials.icon', ['name' => 'print']) Print</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="empty-row">Koi job order nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($jobRows->count())
                            <tfoot>
                            <tr>
                                <td colspan="2">Total (excluding cancelled)</td>
                                <td class="text-end num">{{ pkr($rRev) }}</td>
                                <td class="text-end num v-green">{{ pkr($rRec) }}</td>
                                <td class="text-end num">{{ pkr($rTrans) }}</td>
                                <td class="text-end num">{{ pkr($rPort) }}</td>
                                <td class="text-end num">{{ pkr($rExp) }}</td>
                                <td class="text-end num v-red">{{ pkr($rCost) }}</td>
                                <td class="text-end num {{ $rProfit < 0 ? 'v-red' : 'v-green' }}">{{ pkr($rProfit) }}</td>
                                <td colspan="2"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
        <p class="muted small">Note: Sirf un expenses/port entries/transports ka kharcha count hota hai jo job order se link hain.</p>
    @endif

    {{-- ============ EXPENSES ============ --}}
    @if($tab === 'expenses')
        <div class="card no-print">
            <div class="card-body">
                <form class="filter-bar" style="margin:0" method="GET" action="{{ route('reports') }}">
                    <input type="hidden" name="tab" value="expenses">
                    <div class="field">
                        <label>From</label>
                        <input type="date" name="from" value="{{ $from }}">
                    </div>
                    <div class="field">
                        <label>To</label>
                        <input type="date" name="to" value="{{ $to }}">
                    </div>
                    <button class="btn btn-dark" type="submit">Filter</button>
                    @if($from || $to)
                        <a href="{{ route('reports', ['tab' => 'expenses']) }}" class="btn btn-outline">Reset</a>
                    @endif
                </form>
            </div>
        </div>
        <div class="two-col even">
            <div class="card">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'expenses']) Month wise Expenses</div></div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Month</th><th class="text-center">Entries</th><th class="text-end">Total</th><th class="no-print">Action</th></tr></thead>
                            <tbody>
                            @forelse($byMonth as $month => $row)
                                <tr>
                                    <td class="strong">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}</td>
                                    <td class="text-center">{{ $row['count'] }}</td>
                                    <td class="text-end num">{{ pkr($row['total']) }}</td>
                                    <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('expenses.index') }}">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty-row">Koi expense nahi.</td></tr>
                            @endforelse
                            </tbody>
                            @if($byMonth->count())
                                <tfoot><tr><td colspan="2">Total</td><td class="text-end num">{{ pkr($expenses->sum('amount')) }}</td><td class="no-print"></td></tr></tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'chart']) Category wise Expenses</div></div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Category</th><th class="text-center">Entries</th><th class="text-end">Total</th><th class="no-print">Action</th></tr></thead>
                            <tbody>
                            @forelse($byCategory as $cat => $row)
                                <tr>
                                    <td class="strong">{{ $cat }}</td>
                                    <td class="text-center">{{ $row['count'] }}</td>
                                    <td class="text-end num">{{ pkr($row['total']) }}</td>
                                    <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('expenses.index', ['category' => $cat]) }}">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty-row">Koi expense nahi.</td></tr>
                            @endforelse
                            </tbody>
                            @if($byCategory->count())
                                <tfoot><tr><td colspan="2">Total</td><td class="text-end num">{{ pkr($expenses->sum('amount')) }}</td><td class="no-print"></td></tr></tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ SALARY ============ --}}
    @if($tab === 'salary')
        @php
            $tSalary = $staff->sum(fn ($s) => (float) $s->payments->where('type', 'salary')->sum('amount'));
            $tAdvance = $staff->sum(fn ($s) => (float) $s->payments->where('type', 'advance')->sum('amount'));
            $tBonus = $staff->sum(fn ($s) => (float) $s->payments->where('type', 'bonus')->sum('amount'));
        @endphp
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'staff']) Staff Salary Sheet</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Emp No.</th>
                            <th>Name</th>
                            <th>Designation</th>
                            <th class="text-end">Monthly Salary</th>
                            <th class="text-end">Salary Paid</th>
                            <th class="text-end">Advance</th>
                            <th class="text-end">Bonus</th>
                            <th class="text-end">Total Paid</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($staff as $s)
                            @php
                                $sp = (float) $s->payments->where('type', 'salary')->sum('amount');
                                $ap = (float) $s->payments->where('type', 'advance')->sum('amount');
                                $bp = (float) $s->payments->where('type', 'bonus')->sum('amount');
                            @endphp
                            <tr>
                                <td class="strong">{{ $s->emp_no }}</td>
                                <td><a class="link" href="{{ route('staff.show', $s) }}">{{ $s->name }}</a></td>
                                <td>{{ $s->designation ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($s->salary) }}</td>
                                <td class="text-end num">{{ pkr($sp) }}</td>
                                <td class="text-end num v-gold">{{ pkr($ap) }}</td>
                                <td class="text-end num v-purple">{{ pkr($bp) }}</td>
                                <td class="text-end num strong">{{ pkr($sp + $ap + $bp) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('staff.show', $s) }}">View / Pay</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi staff member nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($staff->count())
                            <tfoot>
                            <tr>
                                <td colspan="4">Total Paid</td>
                                <td class="text-end num">{{ pkr($tSalary) }}</td>
                                <td class="text-end num">{{ pkr($tAdvance) }}</td>
                                <td class="text-end num">{{ pkr($tBonus) }}</td>
                                <td class="text-end num">{{ pkr($tSalary + $tAdvance + $tBonus) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ STAFF PAYMENTS (ASSIGNED CASH) ============ --}}
    @if($tab === 'staff_payments')
        @php
            $spTotalGiven = (float) $staffPaymentMembers->sum(fn ($s) => $s->payments->sum('amount'));
            $spTotalSpent = (float) $staffPaymentMembers->sum(fn ($s) => $s->expenses->sum('amount'));
            $spBalance = $spTotalGiven - $spTotalSpent;
        @endphp
        <div class="stat-row">
            <div class="stat"><div class="label">Total Assigned (+)</div><div class="value v-green">{{ pkr($spTotalGiven) }}</div></div>
            <div class="stat"><div class="label">Total Expenses (-)</div><div class="value v-red">{{ pkr($spTotalSpent) }}</div></div>
            <div class="stat"><div class="label">Remaining Balance</div><div class="value v-blue">{{ pkr($spBalance) }}</div></div>
        </div>

        <div class="card" style="margin-bottom:16px">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'staff']) Staff wise Assigned Payments Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Emp No.</th>
                            <th>Staff Member</th>
                            <th>Designation</th>
                            <th class="text-end">Assigned (+)</th>
                            <th class="text-end">Expenses (-)</th>
                            <th class="text-end">Balance</th>
                            <th class="no-print">Portal</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($staffPaymentMembers as $sm)
                            @php
                                $mGiven = (float) $sm->payments->sum('amount');
                                $mSpent = (float) $sm->expenses->sum('amount');
                                $mBal = $mGiven - $mSpent;
                            @endphp
                            <tr>
                                <td class="strong">{{ $sm->emp_no }}</td>
                                <td><a class="link" href="{{ route('staff.portal', ['staff_id' => $sm->id]) }}">{{ $sm->name }}</a></td>
                                <td>{{ $sm->designation ?: '-' }}</td>
                                <td class="text-end num v-green">{{ pkr($mGiven) }}</td>
                                <td class="text-end num v-red">{{ pkr($mSpent) }}</td>
                                <td class="text-end num strong {{ $mBal < 0 ? 'v-red' : 'v-blue' }}">{{ pkr($mBal) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('staff.portal', ['staff_id' => $sm->id]) }}">Open Portal</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Koi staff member nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                        @if($staffPaymentMembers->count())
                            <tfoot>
                            <tr>
                                <td colspan="3">Total</td>
                                <td class="text-end num">{{ pkr($spTotalGiven) }}</td>
                                <td class="text-end num">{{ pkr($spTotalSpent) }}</td>
                                <td class="text-end num">{{ pkr($spBalance) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'chart']) Assigned Payments Record (Date-wise)</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Staff Member</th>
                            <th>Type</th>
                            <th>Notes / Purpose</th>
                            <th class="text-end">Amount (PKR)</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($assignedPayments as $ap)
                            <tr>
                                <td class="nowrap">{{ fmt_date($ap->pay_date) }}</td>
                                <td><a class="link" href="{{ route('staff.portal', ['staff_id' => $ap->staff_id]) }}">{{ $ap->staff->name ?? '-' }}</a></td>
                                <td><span class="badge badge-blue">{{ ucfirst($ap->type) }}</span></td>
                                <td>{{ $ap->notes ?: 'Cash assigned to staff' }}</td>
                                <td class="text-end num strong v-green">{{ pkr($ap->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-row">Abhi koi assigned payment record nahi hai.</td></tr>
                        @endforelse
                        </tbody>
                        @if($assignedPayments->count())
                            <tfoot>
                            <tr>
                                <td colspan="4" class="text-end">Total Assigned</td>
                                <td class="text-end num">{{ pkr($assignedPayments->sum('amount')) }}</td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ INVESTORS ============ --}}
    @if($tab === 'investors')
        @php
            $iInv = 0; $iProfit = 0; $iWith = 0;
        @endphp
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'investors']) Investor Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Investor</th>
                            <th>Phone</th>
                            <th style="text-align:right">Invested</th>
                            <th style="text-align:right">Commission Earned</th>
                            <th style="text-align:right">Profit Paid</th>
                            <th style="text-align:right">Withdrawn</th>
                            <th style="text-align:right">Net Capital</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($investors as $inv)
                            @php
                                $invAmt = (float) $inv->transactions->where('type', 'investment')->sum('amount');
                                $commAmt = (float) $investorDeposits->where('investor_id', $inv->id)->sum('investor_commission_amount');
                                $prAmt = (float) $inv->transactions->where('type', 'profit')->sum('amount');
                                $wdAmt = (float) $inv->transactions->where('type', 'withdrawal')->sum('amount');
                                $iInv += $invAmt; $iProfit += $prAmt; $iWith += $wdAmt;
                            @endphp
                            <tr>
                                <td><a class="link" href="{{ route('investors.show', $inv) }}">{{ $inv->name }}</a></td>
                                <td>{{ $inv->phone ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($invAmt) }}</td>
                                <td class="text-end num" style="color:#0f766e;font-weight:700;">{{ pkr($commAmt) }}</td>
                                <td class="text-end num">{{ pkr($prAmt) }}</td>
                                <td class="text-end num">{{ pkr($wdAmt) }}</td>
                                <td class="text-end num strong">{{ pkr($invAmt - $wdAmt) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('investors.show', $inv) }}">View Ledger</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Koi investor nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($investors->count())
                            <tfoot>
                            <tr>
                                <td colspan="2">Total</td>
                                <td class="text-end num">{{ pkr($iInv) }}</td>
                                <td class="text-end num" style="color:#0f766e;font-weight:700;">{{ pkr($investorDeposits->sum('investor_commission_amount')) }}</td>
                                <td class="text-end num">{{ pkr($iProfit) }}</td>
                                <td class="text-end num">{{ pkr($iWith) }}</td>
                                <td class="text-end num">{{ pkr($iInv - $iWith) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:16px">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'deposits']) Investor Deposit &amp; Commission Breakdown (Finance Details)</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Deposit No.</th>
                            <th>Investor</th>
                            <th>Job Order</th>
                            <th>Shipping Line</th>
                            <th>Deposit Date</th>
                            <th style="text-align:right">Invested (Deposit)</th>
                            <th style="text-align:center">Commission %</th>
                            <th style="text-align:right">Commission (PKR)</th>
                            <th>Collected By</th>
                            <th>Status</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($investorDeposits as $dep)
                            <tr>
                                <td><a class="link" href="{{ route('deposits.show', $dep) }}">{{ $dep->deposit_no }}</a></td>
                                <td>{{ $dep->investor->name ?? '-' }}</td>
                                <td>
                                    @if($dep->jobOrder)
                                        <a class="link" href="{{ route('job-orders.show', $dep->jobOrder) }}">{{ $dep->jobOrder->order_no }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $dep->shippingLine->name ?? '-' }}</td>
                                <td>{{ fmt_date($dep->deposit_date) }}</td>
                                <td class="text-end num">{{ pkr($dep->deposit_amount) }}</td>
                                <td class="text-center">{{ number_format((float) $dep->investor_commission_pct, 2) }}%</td>
                                <td class="text-end num" style="color:#0f766e;font-weight:700;">{{ pkr($dep->investor_commission_amount) }}</td>
                                <td>{{ ($dep->refund_collected_by ?? 'office') === 'self_investor' ? 'Self Investor' : 'Office' }}</td>
                                <td>{!! status_badge($dep->status) !!}</td>
                                <td class="no-print" style="display:flex;gap:6px;">
                                    <a class="btn btn-outline btn-sm" href="{{ route('deposits.show', $dep) }}">View</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('deposits.print', $dep) }}" target="_blank">Invoice</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="empty-row">Koi investor deposit record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
            <div class="card" style="margin-top:16px">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'money']) All Investor Transactions Ledger</div></div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Doc No.</th>
                                <th>Investor</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Notes / Reference</th>
                                <th class="text-end">Investment (+)</th>
                                <th class="text-end">Profit Paid</th>
                                <th class="text-end">Withdrawn (-)</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php $itList = $investorTransactions ?? collect(); @endphp
                            @forelse($itList as $it)
                                <tr>
                                    <td class="nowrap">{{ fmt_date($it->txn_date) }}</td>
                                    <td class="strong">TXN-{{ $it->id }}</td>
                                    <td><a class="link" href="{{ route('investors.show', $it->investor_id) }}">{{ $it->investor->name ?? '-' }}</a></td>
                                    <td><span class="badge {{ $it->type === 'investment' ? 'badge-green' : ($it->type === 'profit' ? 'badge-gold' : 'badge-red') }}">{{ ucfirst($it->type) }}</span></td>
                                    <td>{{ $it->method ?: '-' }}</td>
                                    <td>{{ $it->notes ?: '-' }}</td>
                                    <td class="text-end num v-green">{{ $it->type === 'investment' ? pkr($it->amount) : '-' }}</td>
                                    <td class="text-end num v-gold">{{ $it->type === 'profit' ? pkr($it->amount) : '-' }}</td>
                                    <td class="text-end num v-red">{{ $it->type === 'withdrawal' ? pkr($it->amount) : '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="empty-row">Koi investor transaction nahi mili.</td></tr>
                            @endforelse
                            </tbody>
                            @if($itList->count())
                                <tfoot>
                                <tr>
                                    <td colspan="6" class="text-end strong">Totals</td>
                                    <td class="text-end num v-green">{{ pkr($itList->where('type', 'investment')->sum('amount')) }}</td>
                                    <td class="text-end num v-gold">{{ pkr($itList->where('type', 'profit')->sum('amount')) }}</td>
                                    <td class="text-end num v-red">{{ pkr($itList->where('type', 'withdrawal')->sum('amount')) }}</td>
                                </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
    @endif

    {{-- ============ DO & CLEARANCE ============ --}}
    @if($tab === 'clearance')
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'job']) DO &amp; Clearance Tracking Report</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>Customer</th>
                            <th>BL No.</th>
                            <th>Container No.</th>
                            <th>GD Status</th>
                            <th>Release Order</th>
                            <th>DO Status</th>
                            <th style="text-align:right">DO Payment</th>
                            <th class="no-print">Action / Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($clearanceOrders as $co)
                            <tr>
                                <td><a class="link" href="{{ route('job-orders.show', $co) }}">{{ $co->order_no }}</a></td>
                                <td>{{ $co->customer->name ?? '-' }}</td>
                                <td>{{ $co->bl_no ?: '-' }}</td>
                                <td>{{ $co->container_no ?: '-' }}</td>
                                <td>{{ ucfirst($co->gd_status ?? 'pending') }}</td>
                                <td>{{ ucfirst($co->release_order_status ?? 'pending') }}</td>
                                <td>
                                    @if(($co->do_status ?? 'pending') === 'received')
                                        <span style="color:#059669;font-weight:700;">DO Received</span>
                                    @else
                                        <span style="color:#dc2626;font-weight:700;">DO Pending</span>
                                    @endif
                                </td>
                                <td class="text-end num">{{ pkr($co->do_payment_amount ?? 0) }}</td>
                                <td class="no-print" style="display:flex;gap:6px;">
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.show', $co) }}">View</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.bill', $co) }}" target="_blank">Bill</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.print', $co) }}" target="_blank">Invoice</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ TRANSPORT ============ --}}
    @if($tab === 'transport')
        @php
            $trTotalCost = (float) $transportRows->sum(fn ($t) => $t->totalCost());
            $trTotalPaid = (float) ($transportVouchers ?? collect())->sum('amount');
            $trTotalBal = $trTotalCost - $trTotalPaid;
            $trCompleted = $transportRows->where('payment_status', 'completed')->count();
        @endphp
        <div class="stat-row">
            <div class="stat"><div class="label">Total Transport Cost</div><div class="value v-blue">{{ pkr($trTotalCost) }}</div></div>
            <div class="stat"><div class="label">Total Paid (Vouchers)</div><div class="value v-green">{{ pkr($trTotalPaid) }}</div></div>
            <div class="stat"><div class="label">Remaining Balance</div><div class="value {{ $trTotalBal > 0 ? 'v-red' : 'v-green' }}">{{ pkr($trTotalBal) }}</div></div>
            <div class="stat"><div class="label">Payment Completed</div><div class="value">{{ $trCompleted }} / {{ $transportRows->count() }}</div></div>
        </div>

        <div class="card" style="margin-bottom:16px">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'transport']) Transport-wise Ledger Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Transport Company</th>
                            <th class="text-center">Trips</th>
                            <th class="text-end">Total Cost</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Remaining</th>
                            <th>Payment Status</th>
                            <th class="no-print text-end">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($transportByCompany ?? [] as $tc)
                            <tr>
                                <td><strong>{{ $tc['name'] }}</strong></td>
                                <td class="text-center">{{ $tc['trips'] }}</td>
                                <td class="text-end num"><strong>{{ pkr($tc['total']) }}</strong></td>
                                <td class="text-end num v-green">{{ pkr($tc['paid']) }}</td>
                                <td class="text-end num {{ $tc['balance'] > 0 ? 'v-red' : 'v-green' }}"><strong>{{ pkr($tc['balance']) }}</strong></td>
                                <td>
                                    @if($tc['payment_status'] === 'completed')
                                        <span class="badge badge-green">Completed</span>
                                    @elseif($tc['payment_status'] === 'partial')
                                        <span class="badge badge-gold">Partial</span>
                                    @else
                                        <span class="badge badge-red">Pending</span>
                                    @endif
                                </td>
                                <td class="no-print text-end">
                                    @if($tc['balance'] > 0)
                                        <a class="btn btn-primary btn-sm" href="{{ route('vouchers.create', array_filter(['type' => 'payment', 'job_order_id' => $tc['job_order_id'] ?? null, 'party' => $tc['name'] !== 'Direct / Unassigned' ? $tc['name'] : null])) }}">Pay Remaining</a>
                                    @else
                                        <span class="muted small">Settled</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Koi transport ledger nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom:16px">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'transport']) Transport Trips Report</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Trip No.</th>
                            <th>Transport</th>
                            <th>Job Order</th>
                            <th>Route</th>
                            <th>Date</th>
                            <th style="text-align:right">Total Fare</th>
                            <th style="text-align:right">Paid</th>
                            <th style="text-align:right">Remaining</th>
                            <th>Payment</th>
                            <th class="no-print">Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($transportRows as $tr)
                            <tr>
                                <td>{{ $tr->trip_no }}</td>
                                <td>{{ $tr->transport_name ?: ($tr->vehicle->vehicle_no ?? '-') }}</td>
                                <td>@if($tr->jobOrder)<a class="link" href="{{ route('job-orders.show', $tr->jobOrder) }}">{{ $tr->jobOrder->order_no }}</a>@else - @endif</td>
                                <td>{{ $tr->from_location }} &rarr; {{ $tr->to_location }}</td>
                                <td>{{ fmt_date($tr->trip_date) }}</td>
                                <td class="text-end num">{{ pkr($tr->totalCost()) }}</td>
                                <td class="text-end num v-green">{{ pkr($tr->paid_amount ?? 0) }}</td>
                                <td class="text-end num {{ ($tr->balance_amount ?? 0) > 0 ? 'v-red' : 'v-green' }}"><strong>{{ pkr($tr->balance_amount ?? 0) }}</strong></td>
                                <td>
                                    @if(($tr->payment_status ?? 'pending') === 'completed')
                                        <span class="badge badge-green">Completed</span>
                                    @elseif(($tr->payment_status ?? 'pending') === 'partial')
                                        <span class="badge badge-gold">Partial</span>
                                    @else
                                        <span class="badge badge-red">Pending</span>
                                    @endif
                                </td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('transport.print', $tr) }}" target="_blank">Invoice</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="empty-row">Koi transport record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'money']) Transport Payment Vouchers History</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Voucher No.</th>
                            <th>Date</th>
                            <th>Party</th>
                            <th>Job Order</th>
                            <th>Account</th>
                            <th>Method / Ref</th>
                            <th class="text-end">Amount (PKR)</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($transportVouchers ?? [] as $tv)
                            <tr>
                                <td class="strong">{{ $tv->voucher_no }}</td>
                                <td>{{ fmt_date($tv->voucher_date) }}</td>
                                <td>{{ $tv->party ?: '-' }}</td>
                                <td>@if($tv->jobOrder)<a class="link" href="{{ route('job-orders.show', $tv->jobOrder) }}">{{ $tv->jobOrder->order_no }}</a>@else - @endif</td>
                                <td>{{ $tv->account->title ?? '-' }}</td>
                                <td>{{ $tv->payment_method ?: '-' }}@if($tv->reference) <span class="muted">({{ $tv->reference }})</span>@endif</td>
                                <td class="text-end num strong v-green">{{ pkr($tv->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Abhi koi payment voucher linked nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ PORT CHARGES ============ --}}
    @if($tab === 'port')
        <div class="stat-row">
            <div class="stat"><div class="label">Total Port Entries</div><div class="value">{{ $portRows->count() }}</div></div>
            <div class="stat"><div class="label">Total Port Charges</div><div class="value v-blue">{{ pkr($portRows->sum('charges')) }}</div></div>
        </div>
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'port']) Port Charges Report</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Entry No.</th>
                            <th>Port</th>
                            <th>Type</th>
                            <th>Container No.</th>
                            <th>Job Order</th>
                            <th>Date</th>
                            <th style="text-align:right">Charges</th>
                            <th class="no-print">Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($portRows as $pr)
                            <tr>
                                <td>{{ $pr->entry_no }}</td>
                                <td>{{ $pr->port_name }}</td>
                                <td>{{ ucwords(str_replace('_', ' ', $pr->entry_type)) }}</td>
                                <td>{{ $pr->container_no }}</td>
                                <td>@if($pr->jobOrder)<a class="link" href="{{ route('job-orders.show', $pr->jobOrder) }}">{{ $pr->jobOrder->order_no }}</a>@else - @endif</td>
                                <td>{{ fmt_date($pr->entry_date) }}</td>
                                <td class="text-end num">{{ pkr($pr->charges) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('port.print', $pr) }}" target="_blank">Invoice</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Koi port entry nahi mili.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
