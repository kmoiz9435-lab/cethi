@extends('layouts.app')

@section('title', 'Empty Returns')

@section('content')
    <div class="page-head">
        <div>
            <h2>Empty Return Tracking</h2>
            <p>Kis Job Order ki return gari / empty container wapas aa rahi hai aur detention status.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('deposits.index') }}" class="btn btn-outline">All Deposits</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form class="filter-bar" method="GET" action="{{ route('empty-returns.index') }}" style="margin-bottom:16px;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search Job Order, Container, Deposit No...">
                <button type="submit" class="btn btn-dark">Filter</button>
                @if(request('q'))
                    <a href="{{ route('empty-returns.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>

            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>Deposit No.</th>
                        <th>Job Order</th>
                        <th>Customer</th>
                        <th>Container No.</th>
                        <th>Shipping Line</th>
                        <th>Deposit Date</th>
                        <th>Free Days</th>
                        <th>Empty Return Date</th>
                        <th>Detention</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($deposits as $d)
                        <tr>
                            <td><a class="link" href="{{ route('deposits.show', $d) }}">{{ $d->deposit_no }}</a></td>
                            <td>
                                @if($d->jobOrder)
                                    <a class="link" href="{{ route('job-orders.show', $d->jobOrder) }}">{{ $d->jobOrder->order_no }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $d->jobOrder->customer->name ?? '-' }}</td>
                            <td><b>{{ $d->container_no }}</b></td>
                            <td>{{ $d->shippingLine->name ?? '-' }}</td>
                            <td>{{ fmt_date($d->deposit_date) }}</td>
                            <td>{{ $d->free_days ?? 0 }} days</td>
                            <td>
                                @if($d->empty_return_date)
                                    {{ fmt_date($d->empty_return_date) }}
                                @else
                                    <span style="color:#d97706;font-weight:600;">Returning / Pending</span>
                                @endif
                            </td>
                            <td>{{ $d->detention_days ?? 0 }}d ({{ pkr($d->detention_amount ?? 0) }})</td>
                            <td>{!! status_badge($d->status) !!}</td>
                            <td class="text-end">
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('deposits.print', $d) }}" target="_blank" title="Print / PDF">@include('partials.icon', ['name' => 'print'])</a>
                                    <a class="btn btn-dark btn-sm" href="{{ route('deposits.show', $d) }}">Record Return / Refund</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center muted">Koi empty return record nahi mila.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top:16px;">{{ $deposits->links() }}</div>
        </div>
    </div>
@endsection
