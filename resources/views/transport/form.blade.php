@extends('layouts.app')

@section('title', $transport->exists ? 'Edit Trip' : 'New Trip')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $transport->exists ? 'Edit Trip ' . $transport->trip_no : 'New Transport Trip' }}</h2>
            <p>Gaari, driver, route aur kharcha (fare, diesel, other) record karein.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('transport.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $transport->exists ? route('transport.update', $transport) : route('transport.store') }}">
                @csrf
                @if($transport->exists) @method('PUT') @endif
                <div class="form-grid cols-3">
                    <div class="field">
                        <label for="vehicle_id">Vehicle</label>
                        <select id="vehicle_id" name="vehicle_id">
                            <option value="">-- Select Vehicle --</option>
                            @foreach($vehicles as $v)
                                <option value="{{ $v->id }}" @selected(old('vehicle_id', $transport->vehicle_id) == $v->id)>{{ $v->vehicle_no }}@if($v->type) – {{ $v->type }}@endif</option>
                            @endforeach
                        </select>
                        <div class="hint">Vehicle list mein na ho to <a class="link" href="{{ route('vehicles.index') }}">Vehicles</a> se add karein.</div>
                    </div>
                    <div class="field">
                        <label for="job_order_id">Job Order (optional)</label>
                        <select id="job_order_id" name="job_order_id">
                            <option value="">-- Link Job Order --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}" @selected(old('job_order_id', $transport->job_order_id) == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="status">Status <span class="req">*</span></label>
                        <select id="status" name="status" required>
                            @foreach($statuses as $st)
                                <option value="{{ $st }}" @selected(old('status', $transport->status) === $st)>{{ status_label($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="driver_name">Driver Name</label>
                        <input type="text" id="driver_name" name="driver_name" value="{{ old('driver_name', $transport->driver_name) }}">
                    </div>
                    <div class="field">
                        <label for="driver_phone">Driver Phone</label>
                        <input type="text" id="driver_phone" name="driver_phone" value="{{ old('driver_phone', $transport->driver_phone) }}">
                    </div>
                    <div class="field">
                        <label for="trip_date">Trip Date <span class="req">*</span></label>
                        <input type="date" id="trip_date" name="trip_date" value="{{ old('trip_date', $transport->trip_date ? \Illuminate\Support\Carbon::parse($transport->trip_date)->toDateString() : now()->toDateString()) }}" required>
                    </div>
                    <div class="field">
                        <label for="from_location">From</label>
                        <input type="text" id="from_location" name="from_location" value="{{ old('from_location', $transport->from_location) }}" placeholder="e.g. Karachi Port">
                    </div>
                    <div class="field">
                        <label for="to_location">To</label>
                        <input type="text" id="to_location" name="to_location" value="{{ old('to_location', $transport->to_location) }}" placeholder="e.g. Lahore Dry Port">
                    </div>
                    <div class="field">
                        <label for="fare_amount">Fare Amount (PKR) <span class="req">*</span></label>
                        <input type="number" id="fare_amount" name="fare_amount" min="0" step="0.01" required value="{{ old('fare_amount', $transport->fare_amount ?? 0) }}">
                    </div>
                    <div class="field">
                        <label for="diesel_amount">Diesel Amount (PKR)</label>
                        <input type="number" id="diesel_amount" name="diesel_amount" min="0" step="0.01" value="{{ old('diesel_amount', $transport->diesel_amount ?? 0) }}">
                    </div>
                    <div class="field">
                        <label for="other_expense">Other Expense (PKR)</label>
                        <input type="number" id="other_expense" name="other_expense" min="0" step="0.01" value="{{ old('other_expense', $transport->other_expense ?? 0) }}">
                    </div>
                    <div class="field col-3">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes">{{ old('notes', $transport->notes) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('transport.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $transport->exists ? 'Update Trip' : 'Save Trip' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
