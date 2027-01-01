@extends('layouts.app')

@section('title', 'Transport')

@section('content')
    <div class="page-head">
        <div>
            <h2>Transport</h2>
            <p>Transport companies ki maloomat (Name, Phone, Address, Notes).</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('vehicles.index') }}" class="btn btn-outline">@include('partials.icon', ['name' => 'transport']) Vehicles</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('transport.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) Add Transport</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('transport.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Transport name, phone, address...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request('q'))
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
                        <th>Transport Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th class="text-end">Opening Balance</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($transports as $tr)
                        <tr>
                            <td class="muted">{{ $transports->firstItem() + $loop->index }}</td>
                            <td class="strong"><a class="link" href="{{ route('ledgers', ['tab' => 'transport', 'transport_name' => $tr->transport_name]) }}">{{ $tr->transport_name }}</a></td>
                            <td>{{ $tr->transport_phone ?: '-' }}</td>
                            <td>{{ $tr->transport_address ?: '-' }}</td>
                            <td class="text-end num">{{ pkr($tr->opening_balance ?? 0) }}</td>
                            <td class="text-end num">{{ pkr($tr->total) }}</td>
                            <td class="text-end num v-green">{{ pkr($tr->paid) }}</td>
                            <td class="text-end num strong {{ $tr->balance > 0 ? 'v-red' : 'v-green' }}">{{ pkr($tr->balance) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('ledgers', ['tab' => 'transport', 'transport_name' => $tr->transport_name]) }}" title="Ledger">@include('partials.icon', ['name' => 'eye'])</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('transport.edit', $tr->model) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('transport.destroy', $tr->model) }}" data-confirm="Transport {{ $tr->transport_name }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-row">Koi transport record nahi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transports->links() }}
        </div>
    </div>
@endsection
