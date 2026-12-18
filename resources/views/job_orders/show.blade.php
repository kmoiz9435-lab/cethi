@extends('layouts.app')

@section('title', 'Job Order ' . $order->order_no)

@section('content')
    <div class="page-head">
        <div>
            <h2>Job Order {{ $order->order_no }} {!! status_badge($order->status) !!}</h2>
            <p>{{ $order->customer->name ?? '-' }} · {{ fmt_date($order->order_date) }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('job-orders.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('job-orders.print', $order) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print</a>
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
        <div class="card-body" style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;">
            <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;">
                <div>
                    <span style="font-size:0.78rem;color:#64748b;display:block;">GD Clearance</span>
                    <b>{{ ucfirst($order->gd_status ?? 'pending') }}</b>
                </div>
                <div>
                    <span style="font-size:0.78rem;color:#64748b;display:block;">Release Order</span>
                    <b>{{ ucfirst($order->release_order_status ?? 'pending') }}</b>
                </div>
                <div>
                    <span style="font-size:0.78rem;color:#64748b;display:block;">DO Status (Must)</span>
                    @if(($order->do_status ?? 'pending') === 'received')
                        <span style="color:#059669;font-weight:700;">&#10003; DO Received</span>
                    @else
                        <span style="color:#dc2626;font-weight:700;">&#9888; DO Pending (Clear Nahi Hua)</span>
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
                        <div class="dt">Company</div>
                        <div class="dd">{{ $order->customer->company ?? '-' }}</div>
                    </div>
                    <div class="dl-item full">
                        <div class="dt">Description</div>
                        <div class="dd">{{ $order->description }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Size</div>
                        <div class="dd">{{ $order->size }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Quantity</div>
                        <div class="dd">{{ $order->qty }} container(s)</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Rate</div>
                        <div class="dd">{{ pkr($order->rate) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Total Amount</div>
                        <div class="dd">{{ pkr($order->total_amount) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Order Date</div>
                        <div class="dd">{{ fmt_date($order->order_date) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Delivery Date</div>
                        <div class="dd">{{ $order->delivery_date ? fmt_date($order->delivery_date) : '-' }}</div>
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
                    <div class="card-title">@include('partials.icon', ['name' => 'chart']) Profit Summary</div>
                </div>
                <div class="card-body">
                    @php
                        $transportCost = $order->transportCost();
                        $portCost = $order->portCost();
                        $expenseCost = $order->expenseCost();
                        $totalCost = $order->totalCost();
                        $profit = $order->profit();
                    @endphp
                    <div class="dl" style="grid-template-columns:1fr">
                        <div class="dl-item">
                            <div class="dt">Order Revenue</div>
                            <div class="dd">{{ pkr($order->total_amount) }}</div>
                        </div>
                        <div class="dl-item">
                            <div class="dt">Transport Cost</div>
                            <div class="dd v-red">− {{ pkr($transportCost) }}</div>
                        </div>
                        <div class="dl-item">
                            <div class="dt">Port Charges</div>
                            <div class="dd v-red">− {{ pkr($portCost) }}</div>
                        </div>
                        <div class="dl-item">
                            <div class="dt">Direct Expenses</div>
                            <div class="dd v-red">− {{ pkr($expenseCost) }}</div>
                        </div>
                        <div class="dl-item" style="border-bottom:none">
                            <div class="dt">Estimated Profit</div>
                            <div class="dd" style="font-size:20px; font-weight:800; color:{{ $profit < 0 ? '#b91c1c' : '#15803d' }}">{{ pkr($profit) }}</div>
                        </div>
                    </div>
                    @if(auth()->user()->canEdit())
                        <div class="form-actions" style="margin-top:14px; padding-top:12px; justify-content:flex-start; gap:7px">
                            <a href="{{ route('deposits.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Deposit</a>
                            <a href="{{ route('transport.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Trip</a>
                            <a href="{{ route('port.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Port Entry</a>
                            <a href="{{ route('expenses.create', ['job_order_id' => $order->id]) }}" class="btn btn-outline btn-sm">+ Expense</a>
                        </div>
                    @endif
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
                            <td>{!! status_badge($trip->status) !!}</td>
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
@endsection
