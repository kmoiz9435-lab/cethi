@extends('layouts.app')

@section('title', 'Shipping Lines')

@section('content')
    <div class="page-head">
        <div>
            <h2>Container Shipping Lines</h2>
            <p>Jin shipping lines ke paas security deposits jama hote hain unki list aur line-wise hisab.</p>
        </div>
        <div class="head-actions">
            <button type="button" class="btn btn-outline" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print / PDF</button>
            <a href="{{ route('deposits.index') }}" class="btn btn-outline">Deposits</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('shipping-lines.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) New Shipping Line</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('shipping-lines.index') }}">
                <div class="field grow">
                    <label>Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Shipping line ka naam...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request('q'))
                    <a href="{{ route('shipping-lines.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Shipping Line</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th class="text-center">Containers</th>
                        <th class="text-end">Deposited</th>
                        <th class="text-end">Refunded</th>
                        <th class="text-end">Outstanding</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($lines as $line)
                        @php
                            $outstanding = (float) $line->pending_amount + ((float) $line->partial_deposit - (float) $line->partial_refund);
                        @endphp
                        <tr>
                            <td class="muted">{{ $lines->firstItem() + $loop->index }}</td>
                            <td class="strong"><a class="link" href="{{ route('ledgers', ['tab' => 'shipping_lines', 'shipping_line_id' => $line->id]) }}">{{ $line->name }}</a></td>
                            <td>{{ $line->contact_person ?: '-' }}</td>
                            <td>{{ $line->phone ?: '-' }}</td>
                            <td class="text-center">{{ $line->deposits_count }}</td>
                            <td class="text-end num">{{ pkr($line->deposited) }}</td>
                            <td class="text-end num v-green">{{ pkr($line->refunded) }}</td>
                            <td class="text-end num strong {{ $outstanding > 0 ? 'v-red' : '' }}">{{ pkr($outstanding) }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('shipping-lines.print', $line) }}" title="Print / PDF">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('deposits.index', ['line' => $line->id]) }}" title="Deposits">@include('partials.icon', ['name' => 'eye'])</a>
                                    @if(auth()->user()->canEdit())
                                        <a class="btn btn-outline btn-icon btn-sm" href="{{ route('shipping-lines.edit', $line) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                        <form class="inline" method="POST" action="{{ route('shipping-lines.destroy', $line) }}" data-confirm="Shipping line {{ $line->name }} delete karni hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-row">Koi shipping line add nahi hui. "New Shipping Line" se add karein.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $lines->links() }}
        </div>
    </div>
@endsection
