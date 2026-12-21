@extends('layouts.app')

@section('title', 'Customers')

@section('content')
    <div class="page-head">
        <div>
            <h2>Customers</h2>
            <p>Customer profiles, unke job orders ka hisab aur payments.</p>
        </div>
        <div class="head-actions">
            @if(auth()->user()->canEdit())
                <a href="{{ route('customers.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Customer</a>
            @endif
        </div>
    </div>

    @php
        $grandOutstanding = $totalBilled - $totalReceived;
    @endphp
    <div class="stat-row">
        <div class="stat"><div class="label">Total Customers</div><div class="value">{{ $customers->total() }}</div></div>
        <div class="stat"><div class="label">Total Billed</div><div class="value v-blue">{{ pkr($totalBilled) }}</div></div>
        <div class="stat"><div class="label">Total Received</div><div class="value v-green">{{ pkr($totalReceived) }}</div></div>
        <div class="stat"><div class="label">Outstanding</div><div class="value {{ $grandOutstanding > 0 ? 'v-red' : 'v-green' }}">{{ pkr($grandOutstanding) }}</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('customers.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, company ya phone...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request('q'))
                    <a href="{{ route('customers.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Company</th>
                        <th>Phone</th>
                        <th class="text-end">Billed</th>
                        <th class="text-end">Received</th>
                        <th class="text-end">Balance</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($customers as $c)
                        @php $bal = (float) $c->billed - (float) $c->received; @endphp
                        <tr>
                            <td class="muted">{{ $customers->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('customers.show', $c) }}">{{ $c->name }}</a></td>
                            <td>{{ $c->company ?: '-' }}</td>
                            <td>{{ $c->phone ?: '-' }}</td>
                            <td class="text-end num">{{ pkr($c->billed) }}</td>
                            <td class="text-end num v-green">{{ pkr($c->received) }}</td>
                            <td class="text-end num strong {{ $bal > 0 ? 'v-red' : ($bal < 0 ? 'v-blue' : '') }}">{{ pkr($bal) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('customers.print', $c) }}" target="_blank" title="Print / PDF">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('customers.show', $c) }}" title="View">@include('partials.icon', ['name' => 'eye'])</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('customers.edit', $c) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('customers.destroy', $c) }}" data-confirm="Customer {{ $c->name }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Koi customer nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $customers->links() }}
        </div>
    </div>
@endsection
