@extends('layouts.app')

@section('title', 'Job Orders')

@section('content')
    <div class="page-head">
        <div>
            <h2>Job Orders</h2>
            <p>Customer ke job orders: description, container size aur quantity ke saath.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('job-orders.print-list', request()->query()) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
            <a href="{{ route('deposits.index') }}" class="btn btn-outline">@include('partials.icon', ['name' => 'deposits']) Deposits</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('job-orders.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Job Order</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Orders</div><div class="value">{{ $total }}</div></div>
        <div class="stat"><div class="label">Pending</div><div class="value v-blue">{{ $counts['pending'] }}</div></div>
        <div class="stat"><div class="label">In Progress</div><div class="value v-gold">{{ $counts['in_progress'] }}</div></div>
        <div class="stat"><div class="label">Completed</div><div class="value v-green">{{ $counts['completed'] }}</div></div>
        <div class="stat"><div class="label">Cancelled</div><div class="value v-red">{{ $counts['cancelled'] }}</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('job-orders.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Order no, BL, container, vessel, customer, driver, vehicle...">
                </div>
                <div class="field">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        @foreach(['pending', 'in_progress', 'completed', 'cancelled'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ status_label($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>From Date</label>
                    <input type="date" name="from" value="{{ request('from') }}">
                </div>
                <div class="field">
                    <label>To Date</label>
                    <input type="date" name="to" value="{{ request('to') }}">
                </div>
                <button class="btn btn-dark" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'status', 'from', 'to']))
                    <a href="{{ route('job-orders.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <style>
                .job-orders-table-wrap { max-height: none !important; }
                @media (min-width: 769px) {
                    .job-orders-table-wrap { overflow: visible !important; }
                }
                .job-orders-table-wrap .dropdown-menu { min-width: 195px !important; }
                .job-orders-table-wrap .dropdown-item { white-space: nowrap; display: flex; align-items: center; gap: 8px; }
            </style>
            <div class="table-wrap job-orders-table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Job Order No.</th>
                        <th>Customer</th>
                        <th>Description</th>
                        <th>BL No.</th>
                        <th>Container No.</th>
                        <th>Packages</th>
                        <th>Vessel</th>
                        <th>DO Status</th>
                        <th>RO</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $searchQ = trim((string) request('q', ''));
                        $hl = function ($text) use ($searchQ) {
                            $safe = e((string) ($text ?? ''));
                            if ($searchQ === '' || $safe === '') {
                                return $safe;
                            }
                            return preg_replace(
                                '/(' . preg_quote(e($searchQ), '/') . ')/i',
                                '<mark style="background:#fef08a;color:#0f172a;padding:0 2px;border-radius:3px;">$1</mark>',
                                $safe
                            );
                        };
                    @endphp
                    @forelse($orders as $order)
                        <tr>
                            <td class="muted">{{ $orders->firstItem() + $loop->index }}</td>
                            <td class="nowrap">{{ fmt_date($order->order_date) }}</td>
                            <td><a class="link" href="{{ route('job-orders.show', $order) }}">{!! $hl($order->order_no) !!}</a></td>
                            <td>{!! $hl($order->customer->name ?? '-') !!}</td>
                            <td>{!! $hl(\Illuminate\Support\Str::limit($order->description, 34)) !!}</td>
                            <td>{!! $order->bl_no ? $hl($order->bl_no) : '-' !!}</td>
                            <td style="white-space:normal;min-width:130px;">
                                @php
                                    $rawContainers = (string) ($order->container_no ?? '');
                                    $cNos = array_values(array_filter(array_map('trim', explode(',', $rawContainers)), fn ($v) => $v !== '' && strtoupper($v) !== 'N/A'));
                                    if (empty($cNos)) {
                                        $cNos = $order->deposits->pluck('container_no')
                                            ->merge($order->portEntries->pluck('container_no'))
                                            ->flatMap(fn ($v) => array_map('trim', explode(',', (string) $v)))
                                            ->filter(fn ($v) => $v !== '' && strtoupper($v) !== 'N/A')
                                            ->unique()
                                            ->values()
                                            ->all();
                                    }
                                @endphp
                                @if(count($cNos))
                                    @foreach($cNos as $cn)
                                        <div>{!! $hl($cn) !!}</div>
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                            <td>{!! $order->no_of_packages ? $hl($order->no_of_packages) : '-' !!}</td>
                            <td>
                                {!! $order->vessel_name ? $hl($order->vessel_name) : '-' !!}
                                @if($order->vessel_eta)
                                    @php
                                        $etaCarbon = \Illuminate\Support\Carbon::parse($order->vessel_eta)->startOfDay();
                                        $etaBadYear = $etaCarbon->year < 2000;
                                        $etaArrived = ! $etaBadYear && $etaCarbon->lte(now()->startOfDay());
                                    @endphp
                                    <div class="small" style="font-weight:700;color:{{ $etaBadYear ? '#d97706' : ($etaArrived ? '#059669' : '#dc2626') }};">
                                        {{ fmt_date($order->vessel_eta) }}@if($etaBadYear) ⚠@endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if(($order->do_status ?? 'pending') === 'received')
                                    <span style="color:#059669;font-weight:600;font-size:0.82rem;">DO Received</span>
                                @else
                                    <span style="color:#dc2626;font-weight:600;font-size:0.82rem;">DO Pending</span>
                                @endif
                            </td>
                            <td>
                                @if(($order->release_order_status ?? 'pending') === 'cleared')
                                    <span style="color:#059669;font-weight:600;font-size:0.82rem;">RO Cleared</span>
                                @else
                                    <span style="color:#dc2626;font-weight:600;font-size:0.82rem;">RO Pending</span>
                                @endif
                            </td>
                            <td>
                                @if($order->transports->first()?->status === 'gate_out')
                                    <span class="badge badge-green">Gate Out</span>
                                @else
                                    {!! status_badge($order->status) !!}
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="dropdown" style="display:inline-block;">
                                    <button type="button" class="btn btn-outline btn-sm" data-dropdown-toggle>Actions &#9662;</button>
                                    <div class="dropdown-menu" style="right:0;left:auto;min-width:195px;text-align:left;@if($loop->remaining < 2) bottom:calc(100% + 4px);top:auto; @endif">
                                        <a class="dropdown-item" href="{{ route('job-orders.print', $order) }}" target="_blank">@include('partials.icon', ['name' => 'print']) Print / PDF</a>
                                        <a class="dropdown-item" href="{{ route('job-orders.bill', $order) }}">@include('partials.icon', ['name' => 'money']) Bill / Expense Sheet</a>
                                        <a class="dropdown-item" href="{{ route('job-orders.show', $order) }}">@include('partials.icon', ['name' => 'eye']) View</a>
                                        @if(auth()->user()->canEdit())
                                            <a class="dropdown-item" href="{{ route('job-orders.edit', $order) }}">@include('partials.icon', ['name' => 'edit']) Edit</a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="empty-row">Koi job order nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links() }}
        </div>
    </div>
@endsection
