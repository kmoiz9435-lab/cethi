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
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Order no, customer, description...">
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
                <button class="btn btn-dark" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'status']))
                    <a href="{{ route('job-orders.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Job Order No.</th>
                        <th>Customer</th>
                        <th>Description</th>
                        <th>BL No.</th>
                        <th>Container No.</th>
                        <th>Packages</th>
                        <th>Vessel</th>
                        <th>Status</th>
                        <th>DO Status</th>
                        <th>Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td class="muted">{{ $orders->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('job-orders.show', $order) }}">{{ $order->order_no }}</a></td>
                            <td>{{ $order->customer->name ?? '-' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($order->description, 34) }}</td>
                            <td>{{ $order->bl_no ?: '-' }}</td>
                            <td>{{ $order->container_no ?: '-' }}</td>
                            <td>{{ $order->no_of_packages ?: '-' }}</td>
                            <td>{{ $order->vessel_name ?: '-' }}</td>
                            <td>
                                @if($order->transports->first()?->status === 'gate_out')
                                    <span class="badge badge-green">Gate Out</span>
                                @else
                                    {!! status_badge($order->status) !!}
                                @endif
                            </td>
                            <td>
                                @if(($order->do_status ?? 'pending') === 'received')
                                    <span style="color:#059669;font-weight:600;font-size:0.82rem;">DO Received</span>
                                @else
                                    <span style="color:#dc2626;font-weight:600;font-size:0.82rem;">DO Pending</span>
                                @endif
                            </td>
                            <td class="nowrap">{{ fmt_date($order->order_date) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('job-orders.print', $order) }}" target="_blank" title="Print / PDF">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-dark btn-sm nowrap" href="{{ route('job-orders.bill', $order) }}" title="Bill / Expense Sheet">@include('partials.icon', ['name' => 'money']) Bill / Expense Sheet</a>
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('job-orders.show', $order) }}" title="View">@include('partials.icon', ['name' => 'eye'])</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('job-orders.edit', $order) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('job-orders.destroy', $order) }}" data-confirm="Job Order {{ $order->order_no }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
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
