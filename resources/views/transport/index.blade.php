@extends('layouts.app')

@section('title', 'Transport')

@section('content')
    <div class="page-head">
        <div>
            <h2>Transport</h2>
            <p>Gaariyan, trips, driver aur fare/diesel ka record.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('vehicles.index') }}" class="btn btn-outline">@include('partials.icon', ['name' => 'transport']) Vehicles</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('transport.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) Add Transport</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Trips</div><div class="value">{{ $summary['trips'] }}</div></div>
        <div class="stat"><div class="label">Total Fare</div><div class="value v-blue">{{ pkr($summary['fare']) }}</div></div>
        <div class="stat"><div class="label">Total Diesel</div><div class="value v-gold">{{ pkr($summary['diesel']) }}</div></div>
        <div class="stat"><div class="label">Other Expenses</div><div class="value v-red">{{ pkr($summary['other']) }}</div></div>
        <div class="stat"><div class="label">Total Transport Cost</div><div class="value">{{ pkr($summary['total']) }}</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1; flex-wrap:wrap" method="GET" action="{{ route('transport.index') }}">
                <input type="date" name="from_date" value="{{ request('from_date') }}" title="From Date">
                <input type="date" name="to_date" value="{{ request('to_date') }}" title="To Date">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Trip no, vehicle, driver, route...">
                </div>
                <div class="field">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        @foreach(['planned', 'in_transit', 'completed', 'cancelled'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ status_label($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-dark" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'status']))
                    <a href="{{ route('transport.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Trip No.</th>
                        <th>Vehicle</th>
                        <th>Route</th>
                        <th>Driver</th>
                        <th>Job Order</th>
                        <th>Date</th>
                        <th class="text-end">Fare</th>
                        <th class="text-end">Diesel</th>
                        <th class="text-end">Other</th>
                        <th class="text-end">Total Cost</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($transports as $trip)
                        <tr>
                            <td class="muted">{{ $transports->firstItem() + $loop->index }}</td>
                            <td class="strong">{{ $trip->trip_no }}</td>
                            <td>{{ $trip->vehicle->vehicle_no ?? '-' }}</td>
                            <td class="nowrap">{{ $trip->from_location ?: '-' }} → {{ $trip->to_location ?: '-' }}</td>
                            <td>{{ $trip->driver_name ?: '-' }}@if($trip->driver_phone)<div class="muted small">{{ $trip->driver_phone }}</div>@endif</td>
                            <td>
                                @if($trip->jobOrder)
                                    <a class="link" href="{{ route('job-orders.show', $trip->jobOrder) }}">{{ $trip->jobOrder->order_no }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="nowrap">{{ fmt_date($trip->trip_date) }}</td>
                            <td class="text-end num">{{ pkr($trip->fare_amount) }}</td>
                            <td class="text-end num">{{ pkr($trip->diesel_amount) }}</td>
                            <td class="text-end num">{{ pkr($trip->other_expense) }}</td>
                            <td class="text-end num strong">{{ pkr($trip->totalCost()) }}</td>
                            <td>{!! status_badge($trip->status) !!}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('transport.print', $trip) }}" target="_blank" title="Print Invoice">@include('partials.icon', ['name' => 'print'])</a>
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('transport.edit', $trip) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('transport.destroy', $trip) }}" data-confirm="Trip {{ $trip->trip_no }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @else
                                        <span class="muted small">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="empty-row">Koi transport trip record nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transports->links() }}
        </div>
    </div>
@endsection
