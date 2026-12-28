@extends('layouts.app')

@section('title', 'Insurance Companies')

@section('content')
    <div class="page-head">
        <div>
            <h2>Insurance Companies</h2>
            <p>Insurance companies ki list, default commission % aur job-wise commission ledger.</p>
        </div>
        <div class="head-actions">
            <button type="button" class="btn btn-outline" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
            <a href="{{ route('reports', ['tab' => 'insurance']) }}" class="btn btn-outline">Insurance Report</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('insurance-companies.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Insurance Company</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('insurance-companies.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Company ka naam, contact ya phone...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request('q'))
                    <a href="{{ route('insurance-companies.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Company Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th class="text-center">Default Comm. %</th>
                        <th class="text-center">Jobs</th>
                        <th class="text-end">Total Duty</th>
                        <th class="text-end">Commission Payable</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($companies as $c)
                        <tr>
                            <td class="muted">{{ $companies->firstItem() + $loop->index }}</td>
                            <td class="strong"><a class="link" href="{{ route('insurance-companies.show', $c) }}">{{ $c->name }}</a></td>
                            <td>{{ $c->contact_person ?: '-' }}</td>
                            <td>{{ $c->phone ?: '-' }}</td>
                            <td class="text-center num">{{ number_format((float) $c->default_commission_pct, 2) }}%</td>
                            <td class="text-center">{{ $c->jobs_count }}</td>
                            <td class="text-end num">{{ pkr($c->total_duty) }}</td>
                            <td class="text-end num strong v-green">{{ pkr($c->total_commission) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('insurance-companies.show', $c) }}" title="View Ledger">@include('partials.icon', ['name' => 'eye'])</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('insurance-companies.edit', $c) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('insurance-companies.destroy', $c) }}" data-confirm="Insurance company {{ $c->name }} delete karni hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-row">Koi insurance company add nahi hui.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $companies->links() }}
        </div>
    </div>
@endsection
