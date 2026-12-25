@extends('layouts.app')

@section('title', 'Job Order ' . $order->order_no)

@section('content')
    <div class="page-head">
        <div>
            <h2>Job Order {{ $order->order_no }} @if($order->transports->first()?->status === 'gate_out')<span class="badge badge-green">Gate Out</span>@else{!! status_badge($order->status) !!}@endif</h2>
            <p>{{ $order->customer->name ?? '-' }} · {{ fmt_date($order->order_date) }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('job-orders.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('job-orders.print', $order) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print</a>
            <a href="{{ route('job-orders.bill', $order) }}" class="btn btn-dark">Bill / Expense Sheet</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('job-orders.edit', $order) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'edit']) Edit</a>
                <form class="inline" method="POST" action="{{ route('job-orders.destroy', $order) }}" data-confirm="Job Order {{ $order->order_no }} delete karna hai?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit">@include('partials.icon', ['name' => 'trash']) Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="display:flex;flex-wrap:wrap;gap:24px;align-items:center;justify-content:space-between;">
            <div style="display:flex;flex-wrap:wrap;gap:28px;align-items:center;">
                <div>
                    <span style="font-size:0.75rem;color:#64748b;display:block;text-transform:uppercase;letter-spacing:0.4px;">GD Clearance</span>
                    <span style="display:inline-block;margin-top:2px;padding:3px 10px;border-radius:999px;font-size:0.82rem;font-weight:700;background:#f1f5f9;color:#0f172a;">{{ ucfirst($order->gd_status ?? 'pending') }}</span>
                </div>
                <div>
                    <span style="font-size:0.75rem;color:#64748b;display:block;text-transform:uppercase;letter-spacing:0.4px;">Release Order</span>
                    <span style="display:inline-block;margin-top:2px;padding:3px 10px;border-radius:999px;font-size:0.82rem;font-weight:700;background:#f1f5f9;color:#0f172a;">{{ ucfirst($order->release_order_status ?? 'pending') }}</span>
                </div>
                <div>
                    <span style="font-size:0.75rem;color:#64748b;display:block;text-transform:uppercase;letter-spacing:0.4px;">DO Status (Must)</span>
                    @if(($order->do_status ?? 'pending') === 'received')
                        <span style="display:inline-block;margin-top:2px;padding:3px 10px;border-radius:999px;font-size:0.82rem;font-weight:700;background:#dcfce7;color:#166534;">&#10003; DO Received</span>
                    @else
                        <span style="display:inline-block;margin-top:2px;padding:3px 10px;border-radius:999px;font-size:0.82rem;font-weight:700;background:#fee2e2;color:#b91c1c;">&#9888; DO Pending (Clear Nahi Hua)</span>
                    @endif
                </div>
            </div>
            @if(($order->do_status ?? 'pending') !== 'received')
                <a href="{{ route('job-orders.edit', $order) }}" class="btn btn-dark btn-sm">Update DO / Clearance</a>
            @endif
        </div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'job']) Order Details</div>
                @if(auth()->user()->canEdit())
                    <form method="POST" action="{{ route('job-orders.status', $order) }}" style="display:flex; gap:6px; align-items:center">
                        @csrf @method('PATCH')
                        <select name="status" style="padding:6px 10px; border:1px solid #d9e0ec; border-radius:8px; font:inherit; font-size:12px">
                            @foreach(['pending', 'in_progress', 'completed', 'cancelled'] as $st)
                                <option value="{{ $st }}" @selected($order->status === $st)>{{ status_label($st) }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-dark btn-sm" type="submit">Update Status</button>
                    </form>
                @endif
            </div>
            <div class="card-body">
                <div class="dl">
                    <div class="dl-item">
                        <div class="dt">Customer</div>
                        <div class="dd"><a class="link" href="{{ route('customers.show', $order->customer_id) }}">{{ $order->customer->name ?? '-' }}</a></div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Consignee Name</div>
                        <div class="dd">{{ $order->consignee_name ?: ($order->customer->company ?? '-') }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Consignee Number</div>
                        <div class="dd">{{ $order->consignee_phone ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Border Agent</div>
                        <div class="dd">{{ $order->border_agent ?: '-' }}</div>
                    </div>
                    <div class="dl-item full">
                        <div class="dt">Description</div>
                        <div class="dd">{{ $order->description }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">BL No.</div>
                        <div class="dd"><b>{{ $order->bl_no ?: '-' }}</b></div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Container No.</div>
                        <div class="dd"><b>{{ $order->container_no ?: '-' }}</b></div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">No. of Packages</div>
                        <div class="dd">{{ $order->no_of_packages ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Document Received Date</div>
                        <div class="dd">{{ $order->document_received_date ? fmt_date($order->document_received_date) : '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Vessel Name</div>
                        <div class="dd">{{ $order->vessel_name ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Vessel ETA Date</div>
                        <div class="dd">{{ $order->vessel_eta ? fmt_date($order->vessel_eta) : '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">GD No.</div>
                        <div class="dd">{{ $order->gd_no ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">GD Date</div>
                        <div class="dd">{{ $order->gd_date ? fmt_date($order->gd_date) : '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">GD Status</div>
                        <div class="dd">{{ ucfirst($order->gd_status ?? 'pending') }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Commodity</div>
                        <div class="dd">{{ $order->commodity ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Assessment</div>
                        <div class="dd">{{ pkr($order->assessable_value ?? 0) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Duty</div>
                        <div class="dd">{{ pkr($order->duty ?? 0) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Insurance Company</div>
                        <div class="dd">{{ $order->insurance_company ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Insurance Commission (%)</div>
                        <div class="dd">{{ $order->insurance_commission_percent ?? 0 }}% ({{ pkr($order->insurance_commission_amount ?? 0) }})</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Insurance Premium</div>
                        <div class="dd">{{ pkr($order->insurance ?? 0) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">GD Weight</div>
                        <div class="dd">{{ $order->gd_weight ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Free Days</div>
                        <div class="dd">{{ $order->free_days ?? '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Marka</div>
                        <div class="dd">{{ $order->marka ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Release Order Date</div>
                        <div class="dd">{{ $order->release_order_date ? fmt_date($order->release_order_date) : '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">DO Payment</div>
                        <div class="dd">{{ pkr($order->do_payment_amount ?? 0) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">GD Custom Expense</div>
                        <div class="dd">{{ pkr($order->custom_expense ?? 0) }}</div>
                    </div>
                    <div class="dl-item full">
                        <div class="dt">Notes</div>
                        <div class="dd">{{ $order->notes ?: '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Created By</div>
                        <div class="dd">{{ $order->creator->name ?? '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Created At</div>
                        <div class="dd">{{ $order->created_at ? $order->created_at->format('d M Y, h:i A') : '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-head">
                    <div class="card-title">@include('partials.icon', ['name' => 'chart']) Summary</div>
                </div>
                <div class="card-body">
                    @php
                        $transportCost = (float) $order->transportCost();
                        $expenseCost = (float) $order->expenseCost();
                        $depositTotal = (float) $order->deposits->sum('deposit_amount');
                        $depositRefunded = (float) $order->deposits->sum('refund_amount');
                        $depositCommAmt = (float) $order->deposits->sum('investor_commission_amount');
                        $firstDeposit = $order->deposits->first();
                        $depositCommPct = (float) ($firstDeposit?->investor_commission_pct ?? 0);
                        $insCommAmt = (float) ($order->insurance_commission_amount ?? 0);
                        $paidVouchers = $order->vouchers->where('type', 'payment');
                        $totalPaidVouchers = (float) $paidVouchers->sum('amount');
                        $receiptVouchers = $order->vouchers->where('type', 'receipt');
                        $totalReceivedVouchers = (float) $receiptVouchers->sum('amount');
                        $trRemaining = max(0, $transportCost - $totalPaidVouchers);
                        $trStatus = $transportCost <= 0 ? 'none' : ($totalPaidVouchers >= $transportCost ? 'paid' : ($totalPaidVouchers > 0 ? 'partial' : 'pending'));

                        $billData = $order->bill_data ?? [];
                        $billReceipt = $billData['receipt'] ?? [];

                        $portExpPaid = (float) $order->expenses->filter(function ($e) {
                            return stripos($e->category ?? '', 'port') !== false;
                        })->sum('amount');
                        $portTotal = (float) ($billReceipt['port_charges'] ?? 0) ?: (float) $order->portEntries->sum('charges');
                        if ($portExpPaid > $portTotal) {
                            $portTotal = $portExpPaid;
                        }
                        $portRem = max(0, $portTotal - $portExpPaid);

                        $doExpPaid = (float) $order->expenses->filter(function ($e) {
                            $c = strtolower(($e->category ?? '') . ' ' . ($e->description ?? ''));
                            return str_contains($c, 'd/o') || str_contains($c, 'do charge') || str_contains($c, 'shipping line');
                        })->sum('amount');
                        $doTotal = (float) ($billReceipt['shipping_do'] ?? 0) ?: (float) ($order->do_payment_amount ?? 0);
                        if ($doExpPaid > $doTotal) {
                            $doTotal = $doExpPaid;
                        }
                        $doRem = max(0, $doTotal - $doExpPaid);

                        $trackerExpPaid = (float) $order->expenses->filter(function ($e) {
                            $c = strtolower(($e->category ?? '') . ' ' . ($e->description ?? ''));
                            return str_contains($c, 'trak') || str_contains($c, 'track');
                        })->sum('amount');
                        $trackerTotal = (float) ($billReceipt['trakker'] ?? 0);
                        if ($trackerExpPaid > $trackerTotal) {
                            $trackerTotal = $trackerExpPaid;
                        }
                        $trackerRem = max(0, $trackerTotal - $trackerExpPaid);
                    @endphp
                    <div class="table-wrap">
                        <table class="tbl" style="font-size:12.5px;">
                            <thead>
                            <tr>
                                <th>Party / Head</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Remaining</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td><strong>Customer (Received)</strong><div class="muted small">{{ $order->customer->name ?? '-' }}</div></td>
                                <td class="text-end num">{{ pkr($order->total_amount ?? 0) }}</td>
                                <td class="text-end num v-green">{{ pkr($totalReceivedVouchers) }}</td>
                                <td class="text-end num">{{ pkr(max(0, (float)($order->total_amount ?? 0) - $totalReceivedVouchers)) }}</td>
                                <td>{!! $totalReceivedVouchers > 0 ? '<span class="badge badge-green">Received</span>' : '<span class="badge badge-blue">Pending</span>' !!}</td>
                            </tr>
                            <tr>
                                <td><strong>Transport</strong><div class="muted small">{{ $order->transports->first()?->transport_name ?: '-' }}</div></td>
                                <td class="text-end num">{{ pkr($transportCost) }}</td>
                                <td class="text-end num v-green">{{ pkr($totalPaidVouchers) }}</td>
                                <td class="text-end num {{ $trRemaining > 0 ? 'v-red' : 'v-green' }}">{{ pkr($trRemaining) }}</td>
                                <td>
                                    @if($trStatus === 'paid')
                                        <span class="badge badge-green">Paid</span>
                                    @elseif($trStatus === 'partial')
                                        <span class="badge badge-gold">Partial</span>
                                    @elseif($trStatus === 'pending')
                                        <span class="badge badge-red">Pending</span>
                                    @else
                                        <span class="muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Port Charges</strong><div class="muted small">Staff / Expense se paid</div></td>
                                <td class="text-end num">{{ pkr($portTotal) }}</td>
                                <td class="text-end num v-green">{{ pkr($portExpPaid) }}</td>
                                <td class="text-end num {{ $portRem > 0 ? 'v-red' : 'v-green' }}">{{ pkr($portRem) }}</td>
                                <td>
                                    @if($portTotal <= 0)
                                        <span class="muted small">-</span>
                                    @elseif($portRem <= 0)
                                        <span class="badge badge-green">Paid</span>
                                    @elseif($portExpPaid > 0)
                                        <span class="badge badge-gold">Partial</span>
                                    @else
                                        <span class="badge badge-red">Pending</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>D/O Charges</strong><div class="muted small">Status: {{ ucfirst($order->do_status ?? 'pending') }}</div></td>
                                <td class="text-end num">{{ pkr($doTotal) }}</td>
                                <td class="text-end num v-green">{{ pkr($doExpPaid) }}</td>
                                <td class="text-end num {{ $doRem > 0 ? 'v-red' : 'v-green' }}">{{ pkr($doRem) }}</td>
                                <td>
                                    @if($doTotal <= 0)
                                        <span class="muted small">-</span>
                                    @elseif($doRem <= 0)
                                        <span class="badge badge-green">Paid</span>
                                    @elseif($doExpPaid > 0)
                                        <span class="badge badge-gold">Partial</span>
                                    @else
                                        <span class="badge badge-red">Pending</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Tracker Payment</strong><div class="muted small">Trakker trip charges</div></td>
                                <td class="text-end num">{{ pkr($trackerTotal) }}</td>
                                <td class="text-end num v-green">{{ pkr($trackerExpPaid) }}</td>
                                <td class="text-end num {{ $trackerRem > 0 ? 'v-red' : 'v-green' }}">{{ pkr($trackerRem) }}</td>
                                <td>
                                    @if($trackerTotal <= 0)
                                        <span class="muted small">-</span>
                                    @elseif($trackerRem <= 0)
                                        <span class="badge badge-green">Paid</span>
                                    @elseif($trackerExpPaid > 0)
                                        <span class="badge badge-gold">Partial</span>
                                    @else
                                        <span class="badge badge-red">Pending</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Insurance Comm.</strong><div class="muted small">{{ $order->insurance_company ?: '-' }}</div></td>
                                <td class="text-end num">{{ pkr($insCommAmt) }}</td>
                                <td class="text-end num muted">-</td>
                                <td class="text-end num">{{ pkr($insCommAmt) }}</td>
                                <td><span class="muted small">{{ $insCommAmt > 0 ? 'Payable' : '-' }}</span></td>
                            </tr>
                            <tr>
                                <td>
                                    <strong>Security Deposit</strong>
                                    <div class="muted small">
                                        {{ $firstDeposit?->shippingLine?->name ?: '-' }}
                                        @if($depositCommAmt > 0)
                                            &middot; <span style="color:#0f766e;font-weight:700;">Comm: {{ number_format($depositCommPct, 2) }}% ({{ pkr($depositCommAmt) }})</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end num">{{ pkr($depositTotal) }}</td>
                                <td class="text-end num v-green">{{ $depositRefunded > 0 ? pkr($depositRefunded) : '-' }}</td>
                                <td class="text-end num">{{ pkr(max(0, $depositTotal - $depositRefunded)) }}</td>
                                <td>
                                    @if($depositTotal <= 0)
                                        <span class="muted small">-</span>
                                    @elseif($depositRefunded >= $depositTotal)
                                        <span class="badge badge-green">Refunded</span>
                                    @else
                                        <span class="badge badge-blue">Held</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Expenses (Job)</strong><div class="muted small">{{ $order->expenses->count() }} entry(ies)</div></td>
                                <td class="text-end num">{{ pkr($expenseCost) }}</td>
                                <td class="text-end num v-green">{{ pkr($expenseCost) }}</td>
                                <td class="text-end num">PKR 0</td>
                                <td><span class="badge badge-green">{{ $expenseCost > 0 ? 'Paid' : '-' }}</span></td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="form-actions" style="margin-top:14px; padding-top:12px; justify-content:flex-start; gap:7px">
                        <a href="{{ route('deposits.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Deposit</a>
                        <a href="{{ route('transport.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Trip</a>
                        <a href="{{ route('port.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Port Entry</a>
                        <a href="{{ route('expenses.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Expense</a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <div class="card-title">@include('partials.icon', ['name' => 'deposits']) Security Deposits</div>
                </div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Deposit No.</th><th>Container</th><th>Line</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                            <tbody>
                            @forelse($order->deposits as $dep)
                                <tr>
                                    <td><a class="link" href="{{ route('deposits.show', $dep) }}">{{ $dep->deposit_no }}</a></td>
                                    <td>{{ $dep->container_no }}</td>
                                    <td>{{ $dep->shippingLine->name ?? '-' }}</td>
                                    <td class="text-end num">{{ pkr($dep->deposit_amount) }}</td>
                                    <td>{!! status_badge($dep->status) !!}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="empty-row">Is order ke liye koi deposit record nahi.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'transport']) Linked Transport Trips</div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>Trip No.</th><th>Vehicle</th><th>Route</th><th>Driver</th><th>Date</th><th class="text-end">Cost</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($order->transports as $trip)
                        <tr>
                            <td class="strong">{{ $trip->trip_no }}</td>
                            <td>{{ $trip->vehicle->vehicle_no ?? '-' }}</td>
                            <td>{{ $trip->from_location ?: '-' }} → {{ $trip->to_location ?: '-' }}</td>
                            <td>{{ $trip->driver_name ?: '-' }}</td>
                            <td class="nowrap">{{ fmt_date($trip->trip_date) }}</td>
                            <td class="text-end num">{{ pkr($trip->totalCost()) }}</td>
                            <td>@if($trip->status === 'gate_out')<span class="badge badge-green">Gate Out</span>@else{!! status_badge($trip->status) !!}@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-row">Koi transport trip link nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="two-col even">
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'port']) Linked Port Entries</div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>Entry No.</th><th>Type</th><th>Container</th><th class="text-end">Charges</th></tr></thead>
                        <tbody>
                        @forelse($order->portEntries as $entry)
                            <tr>
                                <td class="strong">{{ $entry->entry_no }}</td>
                                <td>{!! status_badge($entry->entry_type) !!}</td>
                                <td>{{ $entry->container_no ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($entry->charges) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-row">Koi port entry link nahi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'expenses']) Linked Expenses</div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>Expense No.</th><th>Category</th><th>Description</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        @forelse($order->expenses as $exp)
                            <tr>
                                <td class="strong">{{ $exp->expense_no }}</td>
                                <td>{{ $exp->category }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($exp->description, 24) }}</td>
                                <td class="text-end num">{{ pkr($exp->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-row">Koi expense link nahi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'money']) Linked Vouchers</div>
            @if(auth()->user()->canEdit())
                <div style="display:flex;gap:6px">
                    <a href="{{ route('vouchers.create', ['type' => 'receipt', 'job_order_id' => $order->id, 'customer_id' => $order->customer_id, 'party' => $order->customer->name ?? '']) }}" class="btn btn-outline btn-sm">+ Receipt</a>
                    <a href="{{ route('vouchers.create', ['type' => 'payment', 'job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Payment</a>
                </div>
            @endif
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>Voucher No.</th><th>Type</th><th>Date</th><th>Party</th><th>Method / Ref</th><th class="text-end">Amount</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse($order->vouchers as $voucher)
                        <tr>
                            <td class="strong">{{ $voucher->voucher_no }}</td>
                            <td>
                                @if($voucher->isReceipt())
                                    <span class="badge" style="background:var(--green-bg);color:var(--green);">Receipt</span>
                                @else
                                    <span class="badge" style="background:var(--red-bg);color:var(--red);">Payment</span>
                                @endif
                            </td>
                            <td class="nowrap">{{ fmt_date($voucher->voucher_date) }}</td>
                            <td>{{ $voucher->party }}</td>
                            <td>{{ $voucher->payment_method }}{{ $voucher->reference ? ' · ' . $voucher->reference : '' }}</td>
                            <td class="text-end num strong">{{ pkr($voucher->amount) }}</td>
                            <td class="text-end"><a class="btn btn-outline btn-icon btn-sm" href="{{ route('vouchers.print', $voucher) }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-row">Is order ke liye koi voucher nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
