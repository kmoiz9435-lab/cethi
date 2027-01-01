@extends('layouts.app')

@section('title', 'Job Order ' . $order->order_no)

@section('content')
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

        $portExpPaid = (float) $order->expenses->filter(fn ($e) => stripos($e->category ?? '', 'port') !== false)->sum('amount');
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

    <style>
        .inv-sheet { background:#fff; border:1px solid #cbd5e1; border-radius:8px; overflow:hidden; }
        .inv-header { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:16px; padding:16px 20px; border-bottom:2px solid #1e293b; background:#f8fafc; }
        .inv-section { padding:14px 20px; border-bottom:1px solid #cbd5e1; }
        .inv-section:last-child { border-bottom:none; }
        .inv-sec-title { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#1e293b; margin:0 0 8px 0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
        .inv-grid { width:100%; border-collapse:collapse; font-size:13.5px; border:1px solid #cbd5e1; }
        .inv-grid td { padding:7px 10px; border:1px solid #cbd5e1; vertical-align:middle; }
        .inv-grid td.lbl { width:10%; color:#334155; font-size:12px; font-weight:700; white-space:nowrap; background:#f1f5f9; }
        .inv-grid td.val { width:15%; color:#0f172a; font-weight:500; background:#fff; }
        .inv-tbl { width:100%; border-collapse:collapse; font-size:13.5px; border:1px solid #cbd5e1; }
        .inv-tbl th { text-align:left; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.4px; color:#1e293b; background:#f1f5f9; padding:9px 12px; border:1px solid #cbd5e1; }
        .inv-tbl td { padding:9px 12px; border:1px solid #cbd5e1; vertical-align:middle; background:#fff; }
        .inv-tbl tbody tr:hover td { background:#f8fafc; }
        .inv-tbl th.text-end, .inv-tbl td.text-end { text-align:right; }
        .inv-empty { text-align:center; color:#94a3b8; padding:12px !important; font-size:12px; }
        @media (max-width: 768px) {
            .inv-grid, .inv-grid tbody, .inv-grid tr, .inv-grid td { display:block; width:100% !important; }
            .inv-grid td.lbl { padding-bottom:0; border-bottom:none; }
            .inv-grid td.val { padding-top:2px; padding-bottom:8px; }
        }
    </style>

    <div class="page-head no-print">
        <div>
            <h2>Job Order {{ $order->order_no }} @if($order->transports->first()?->status === 'gate_out')<span class="badge badge-green">Gate Out</span>@else{!! status_badge($order->status) !!}@endif</h2>
            <p>{{ $order->customer->name ?? '-' }} · {{ fmt_date($order->order_date) }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('job-orders.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('job-orders.print', $order) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print</a>
            <a href="{{ route('job-orders.lifting-letter', $order) }}" class="btn btn-outline">@include('partials.icon', ['name' => 'transport']) Lifting Letter</a>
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

    <div class="inv-sheet">
        {{-- HEADER --}}
        <div class="inv-header">
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;">Job Order / Invoice View</div>
                <div style="font-size:22px;font-weight:800;color:#0f172a;margin-top:2px;">{{ $order->order_no }}</div>
                <div style="font-size:13px;color:#475569;margin-top:4px;">
                    Customer: <a class="link" href="{{ route('customers.show', $order->customer_id) }}"><strong>{{ $order->customer->name ?? '-' }}</strong></a>
                    &nbsp;·&nbsp; Date: <strong>{{ fmt_date($order->order_date) }}</strong>
                </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;">
                <div>
                    <div style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:0.4px;">GD Status</div>
                    <span class="badge" style="background:#f1f5f9;color:#0f172a;margin-top:2px;">{{ ucfirst($order->gd_status ?? 'pending') }}</span>
                </div>
                <div>
                    <div style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:0.4px;">Release Order</div>
                    <span class="badge" style="background:#f1f5f9;color:#0f172a;margin-top:2px;">{{ ucfirst($order->release_order_status ?? 'pending') }}</span>
                </div>
                <div>
                    <div style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:0.4px;">DO Status</div>
                    @if(($order->do_status ?? 'pending') === 'received')
                        <span class="badge badge-green" style="margin-top:2px;">&#10003; DO Received</span>
                    @else
                        <span class="badge badge-red" style="margin-top:2px;">&#9888; DO Pending</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ORDER & SHIPMENT DETAILS (4 ITEMS PER ROW) --}}
        <div class="inv-section">
            <div class="inv-sec-title">Order &amp; Shipment Details</div>
            <table class="inv-grid">
                <tbody>
                    <tr>
                        <td class="lbl">Consignee</td>
                        <td class="val">{{ $order->consignee_name ?: ($order->customer->company ?? '-') }}</td>
                        <td class="lbl">Phone</td>
                        <td class="val">{{ $order->consignee_phone ?: '-' }}</td>
                        <td class="lbl">BL No.</td>
                        <td class="val"><strong>{{ $order->bl_no ?: '-' }}</strong></td>
                        <td class="lbl">Container No.</td>
                        <td class="val"><strong>{{ $order->container_no ?: '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td class="lbl">Vessel</td>
                        <td class="val">{{ $order->vessel_name ?: '-' }}</td>
                        <td class="lbl">Vessel ETA</td>
                        <td class="val">{{ $order->vessel_eta ? fmt_date($order->vessel_eta) : '-' }}</td>
                        <td class="lbl">GD No. / Date</td>
                        <td class="val">{{ $order->gd_no ?: '-' }} @if($order->gd_date)· {{ fmt_date($order->gd_date) }}@endif</td>
                        <td class="lbl">Doc Received</td>
                        <td class="val">{{ $order->document_received_date ? fmt_date($order->document_received_date) : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Commodity</td>
                        <td class="val">{{ $order->commodity ?: ($order->description ?: '-') }}</td>
                        <td class="lbl">Packages</td>
                        <td class="val">{{ $order->no_of_packages ?: '-' }}</td>
                        <td class="lbl">GD Weight</td>
                        <td class="val">{{ $order->gd_weight ?: '-' }}</td>
                        <td class="lbl">Free Days / Marka</td>
                        <td class="val">{{ $order->free_days ?? '-' }} / {{ $order->marka ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Border Agent</td>
                        <td class="val">{{ $order->border_agent ?: '-' }}</td>
                        <td class="lbl">Release Date</td>
                        <td class="val">{{ $order->release_order_date ? fmt_date($order->release_order_date) : '-' }}</td>
                        <td class="lbl">Assessment</td>
                        <td class="val num">{{ pkr($order->assessable_value ?? 0) }}</td>
                        <td class="lbl">Duty</td>
                        <td class="val num">{{ pkr($order->duty ?? 0) }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Insurance Co.</td>
                        <td class="val">{{ $order->insurance_company ?: '-' }}</td>
                        <td class="lbl">Insurance</td>
                        <td class="val num">{{ pkr($order->insurance ?? 0) }} <span class="muted small">({{ $order->insurance_commission_percent ?? 0 }}%)</span></td>
                        <td class="lbl">DO Payment</td>
                        <td class="val num">{{ pkr($order->do_payment_amount ?? 0) }}</td>
                        <td class="lbl">GD Custom Exp.</td>
                        <td class="val num">{{ pkr($order->custom_expense ?? 0) }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Description</td>
                        <td class="val" colspan="3">{{ $order->description ?: '-' }}</td>
                        <td class="lbl">Created By</td>
                        <td class="val">{{ $order->creator->name ?? '-' }}</td>
                        <td class="lbl">Created At</td>
                        <td class="val">{{ $order->created_at ? $order->created_at->format('d M Y, h:i A') : '-' }}</td>
                    </tr>
                    @if($order->notes)
                    <tr>
                        <td class="lbl">Notes</td>
                        <td class="val" colspan="7">{{ $order->notes }}</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- FINANCIAL SUMMARY --}}
        <div class="inv-section">
            <div class="inv-sec-title">
                <span>Payment &amp; Charges Summary</span>
                <span class="no-print" style="display:flex;flex-wrap:wrap;gap:6px;text-transform:none;letter-spacing:0;">
                    <a href="{{ route('deposits.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Deposit</a>
                    <a href="{{ route('transport.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Trip</a>
                    <a href="{{ route('port.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Port Entry</a>
                    <a href="{{ route('expenses.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Expense</a>
                </span>
            </div>
            <div class="table-wrap">
                <table class="inv-tbl">
                    <thead>
                    <tr>
                        <th>Party / Head</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        @php
                            $billGrand = (float) ($billData['grand_total'] ?? 0);
                            $customerBillAmt = $billGrand > 0 ? $billGrand : (float) ($order->total_amount ?? 0);
                            $billAttached = $billGrand > 0 || !empty($order->bill_data);
                        @endphp
                        <td><strong>Customer Bill</strong> <span class="muted small">· {{ $order->customer->name ?? '-' }}</span></td>
                        <td class="text-end num"><strong>{{ pkr($customerBillAmt) }}</strong></td>
                        <td>
                            @if($billAttached)
                                <span class="badge badge-green">Bill Attached</span>
                            @else
                                <span class="badge badge-red">No Bill Attached</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Transport</strong> <span class="muted small">· {{ $order->transports->first()?->transport_name ?: '-' }}</span></td>
                        <td class="text-end num">{{ pkr($transportCost) }}</td>
                        <td>
                            @if($trStatus === 'paid')<span class="badge badge-green">Paid</span>
                            @elseif($trStatus === 'partial')<span class="badge badge-gold">Partial</span>
                            @elseif($trStatus === 'pending')<span class="badge badge-red">Pending</span>
                            @else<span class="muted small">-</span>@endif
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Port Charges</strong> <span class="muted small">· Staff / Expense se paid</span></td>
                        <td class="text-end num">{{ pkr($portTotal) }}</td>
                        <td>
                            @if($portTotal <= 0)<span class="muted small">-</span>
                            @elseif($portRem <= 0)<span class="badge badge-green">Paid</span>
                            @elseif($portExpPaid > 0)<span class="badge badge-gold">Partial</span>
                            @else<span class="badge badge-red">Pending</span>@endif
                        </td>
                    </tr>
                    <tr>
                        <td><strong>D/O Charges</strong> <span class="muted small">· {{ ucfirst($order->do_status ?? 'pending') }}</span></td>
                        <td class="text-end num">{{ pkr($doTotal) }}</td>
                        <td>
                            @if(($order->do_status ?? 'pending') === 'received')<span class="badge badge-green">Paid / Received</span>
                            @elseif($doTotal <= 0)<span class="muted small">-</span>
                            @elseif($doRem <= 0)<span class="badge badge-green">Paid</span>
                            @elseif($doExpPaid > 0)<span class="badge badge-gold">Partial</span>
                            @else<span class="badge badge-red">Pending</span>@endif
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Tracker Payment</strong> <span class="muted small">· Trakker trip charges</span></td>
                        <td class="text-end num">{{ pkr($trackerTotal) }}</td>
                        <td>
                            @if($trackerTotal <= 0)<span class="muted small">-</span>
                            @elseif($trackerRem <= 0)<span class="badge badge-green">Paid</span>
                            @elseif($trackerExpPaid > 0)<span class="badge badge-gold">Partial</span>
                            @else<span class="badge badge-red">Pending</span>@endif
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Insurance Comm.</strong> <span class="muted small">· {{ $order->insurance_company ?: '-' }}</span></td>
                        <td class="text-end num">{{ pkr($insCommAmt) }}</td>
                        <td><span class="muted small">{{ $insCommAmt > 0 ? 'Payable' : '-' }}</span></td>
                    </tr>
                    <tr>
                        <td>
                            <strong>Security Deposit</strong>
                            <span class="muted small">
                                · {{ $firstDeposit?->shippingLine?->name ?: '-' }}
                                @if($depositCommAmt > 0) · Comm: {{ number_format($depositCommPct, 2) }}% ({{ pkr($depositCommAmt) }})@endif
                            </span>
                        </td>
                        <td class="text-end num">{{ pkr($depositTotal) }}</td>
                        <td>
                            @if($depositTotal <= 0)<span class="muted small">-</span>
                            @elseif($depositRefunded >= $depositTotal)<span class="badge badge-green">Refunded</span>
                            @else<span class="badge badge-blue">Held</span>@endif
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Expenses (Job)</strong> <span class="muted small">· {{ $order->expenses->count() }} entry(ies)</span></td>
                        <td class="text-end num">{{ pkr($expenseCost) }}</td>
                        <td><span class="badge badge-green">{{ $expenseCost > 0 ? 'Paid' : '-' }}</span></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- LINKED SECURITY DEPOSITS --}}
        <div class="inv-section">
            <div class="inv-sec-title">Security Deposits ({{ $order->deposits->count() }})</div>
            <div class="table-wrap">
                <table class="inv-tbl">
                    <thead><tr><th>Deposit No.</th><th>Container</th><th>Shipping Line</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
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
                        <tr><td colspan="5" class="inv-empty">Is order ke liye koi deposit record nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- LINKED TRANSPORT TRIPS --}}
        <div class="inv-section">
            <div class="inv-sec-title">Transport Trips ({{ $order->transports->count() }})</div>
            <div class="table-wrap">
                <table class="inv-tbl">
                    <thead><tr><th>Trip No.</th><th>Vehicle</th><th>Route</th><th>Driver</th><th>Date</th><th class="text-end">Cost</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($order->transports as $trip)
                        <tr>
                            <td class="strong">{{ $trip->trip_no }}</td>
                            <td>{{ $trip->vehicle->vehicle_no ?? '-' }}</td>
                            <td>{{ $trip->from_location ?: '-' }} → {{ $trip->to_location ?: '-' }}</td>
                            <td>{{ $trip->driver_name ?: '-' }}</td>
                            <td class="nowrap">{{ ($trip->status === 'gate_out' && $trip->trip_date) ? fmt_date($trip->trip_date) : '-' }}</td>
                            <td class="text-end num">{{ pkr($trip->totalCost()) }}</td>
                            <td>@if($trip->status === 'gate_out')<span class="badge badge-green">Gate Out</span>@else<span class="badge badge-red">Pending</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="inv-empty">Koi transport trip link nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- LINKED PORT ENTRIES --}}
        <div class="inv-section">
            <div class="inv-sec-title">Port Entries ({{ $order->portEntries->count() }})</div>
            <div class="table-wrap">
                <table class="inv-tbl">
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
                        <tr><td colspan="4" class="inv-empty">Koi port entry link nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- LINKED EXPENSES --}}
        <div class="inv-section">
            <div class="inv-sec-title">Expenses ({{ $order->expenses->count() }})</div>
            <div class="table-wrap">
                <table class="inv-tbl">
                    <thead><tr><th>Expense No.</th><th>Category</th><th>Description</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    @forelse($order->expenses as $exp)
                        <tr>
                            <td class="strong">{{ $exp->expense_no }}</td>
                            <td>{{ $exp->category }}</td>
                            <td>{{ $exp->description ?: '-' }}</td>
                            <td class="text-end num">{{ pkr($exp->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="inv-empty">Koi expense link nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- LINKED VOUCHERS --}}
        <div class="inv-section">
            <div class="inv-sec-title">
                <span>Vouchers ({{ $order->vouchers->count() }})</span>
                @if(auth()->user()->canEdit())
                    <span class="no-print" style="display:flex;gap:6px;text-transform:none;letter-spacing:0;">
                        <a href="{{ route('vouchers.create', ['type' => 'receipt', 'job_order_id' => $order->id, 'customer_id' => $order->customer_id, 'party' => $order->customer->name ?? '']) }}" class="btn btn-outline btn-sm">+ Receipt</a>
                        <a href="{{ route('vouchers.create', ['type' => 'payment', 'job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Payment</a>
                    </span>
                @endif
            </div>
            <div class="table-wrap">
                <table class="inv-tbl">
                    <thead><tr><th>Voucher No.</th><th>Type</th><th>Date</th><th>Party</th><th>Method / Ref</th><th class="text-end">Amount</th><th class="text-end no-print">Action</th></tr></thead>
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
                            <td class="text-end no-print"><a class="btn btn-outline btn-icon btn-sm" href="{{ route('vouchers.print', $voucher) }}" target="_blank" title="Print">@include('partials.icon', ['name' => 'print'])</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="inv-empty">Is order ke liye koi voucher nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
