@extends('layouts.app')

@section('title', 'Port Entries')

@section('content')
    <div class="page-head">
        <div>
            <h2>Port</h2>
            <p>Port entries, container gate-in / gate-out, empty return aur port charges.</p>
        </div>
        <div class="head-actions">
            @if(auth()->user()->canEdit())
                <a href="{{ route('port.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Port Entry</a>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Total Port Entries</div><div class="value">{{ $totalEntries }}</div></div>
        <div class="stat"><div class="label">Total Port Charges</div><div class="value v-blue">{{ pkr($totalCharges) }}</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1; flex-wrap:wrap" method="GET" action="{{ route('port.index') }}">
                <input type="date" name="from_date" value="{{ request('from_date') }}" title="From Date">
                <input type="date" name="to_date" value="{{ request('to_date') }}" title="To Date">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Entry no, container no, port, description...">
                </div>
                <div class="field">
                    <label>Entry Type</label>
                    <select name="type">
                        <option value="">All Types</option>
                        @foreach(['gate_in', 'gate_out', 'empty_return', 'other'] as $tp)
                            <option value="{{ $tp }}" @selected(request('type') === $tp)>{{ status_label($tp) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-dark" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'type']))
                    <a href="{{ route('port.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Entry No.</th>
                        <th>Type</th>
                        <th>Container No.</th>
                        <th>Shipping Line</th>
                        <th>Job Order / Customer</th>
                        <th>Port</th>
                        <th>Date</th>
                        <th class="text-end">Charges</th>
                        <th>Description</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td class="muted">{{ $entries->firstItem() + $loop->index }}</td>
                            <td class="strong">{{ $entry->entry_no }}</td>
                            <td>{!! status_badge($entry->entry_type) !!}</td>
                            <td>{{ $entry->container_no ?: '-' }}</td>
                            <td>{{ $entry->shippingLine->name ?? '-' }}</td>
                            <td>
                                @if($entry->jobOrder)
                                    <a class="link" href="{{ route('job-orders.show', $entry->jobOrder) }}">{{ $entry->jobOrder->order_no }}</a>
                                    <div class="muted small">{{ $entry->jobOrder->customer->name ?? '' }}</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $entry->port_name ?: '-' }}</td>
                            <td class="nowrap">{{ fmt_date($entry->entry_date) }}</td>
                            <td class="text-end num strong">{{ pkr($entry->charges) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($entry->description, 28) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('port.print', $entry) }}" target="_blank" title="Print Invoice">@include('partials.icon', ['name' => 'print'])</a>
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('port.edit', $entry) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('port.destroy', $entry) }}" data-confirm="Port Entry {{ $entry->entry_no }} delete karni hai?">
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
                        <tr><td colspan="11" class="empty-row">Koi port entry record nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $entries->links() }}
        </div>
    </div>
@endsection
