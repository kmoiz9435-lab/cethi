@extends('layouts.app')

@section('title', 'Vehicles')

@section('content')
    <div class="page-head">
        <div>
            <h2>Vehicles</h2>
            <p>Company aur kiraye ki gaariyan / trailers.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('transport.index') }}" class="btn btn-outline">Back to Transport</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('vehicles.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Vehicle</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('vehicles.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Vehicle no, type, owner...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request('q'))
                    <a href="{{ route('vehicles.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Vehicle No.</th>
                        <th>Type</th>
                        <th>Model</th>
                        <th>Ownership</th>
                        <th>Owner Name</th>
                        <th class="text-center">Trips</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($vehicles as $v)
                        <tr>
                            <td class="muted">{{ $vehicles->firstItem() + $loop->index }}</td>
                            <td class="strong">{{ $v->vehicle_no }}</td>
                            <td>{{ $v->type ?: '-' }}</td>
                            <td>{{ $v->model ?: '-' }}</td>
                            <td><span class="badge {{ $v->ownership === 'company' ? 'badge-completed' : 'badge-partial' }}">{{ ucfirst($v->ownership) }}</span></td>
                            <td>{{ $v->owner_name ?: '-' }}</td>
                            <td class="text-center">{{ $v->transports_count }}</td>
                            <td><span class="badge {{ $v->is_active ? 'badge-completed' : 'badge-cancelled' }}">{{ $v->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('vehicles.edit', $v) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('vehicles.destroy', $v) }}" data-confirm="Vehicle {{ $v->vehicle_no }} delete karna hai?">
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
                        <tr><td colspan="9" class="empty-row">Koi vehicle add nahi hui.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $vehicles->links() }}
        </div>
    </div>
@endsection
