@extends('layouts.app')

@section('title', $transport->exists ? 'Edit Transport' : 'New Transport')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $transport->exists ? 'Edit Transport ' . $transport->trip_no : 'New Transport' }}</h2>
            <p>Transport ki maloomat (Name, Phone, Address) darj karein.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('transport.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <form method="POST" action="{{ $transport->exists ? route('transport.update', $transport) : route('transport.store') }}">
        @csrf
        @if($transport->exists) @method('PUT') @endif

        <div class="card" style="margin-bottom:16px">
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="transport_name">Transport Name <span class="req">*</span></label>
                        <input type="text" id="transport_name" name="transport_name" value="{{ old('transport_name', $transport->transport_name) }}" placeholder="e.g. Al-Madina Goods Transport" required>
                        @error('transport_name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="transport_phone">Phone</label>
                        <input type="text" id="transport_phone" name="transport_phone" value="{{ old('transport_phone', $transport->transport_phone) }}" placeholder="03XX-XXXXXXX">
                        @error('transport_phone') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="opening_balance">Opening Balance (PKR)</label>
                        <input type="number" step="0.01" id="opening_balance" name="opening_balance" value="{{ old('opening_balance', $transport->opening_balance ?? 0) }}" placeholder="0">
                        @error('opening_balance') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field col-2">
                        <label for="transport_address">Address</label>
                        <input type="text" id="transport_address" name="transport_address" value="{{ old('transport_address', $transport->transport_address) }}" placeholder="e.g. Mauripur Road, Karachi">
                        @error('transport_address') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field col-2">
                        <label for="notes">Notes (optional)</label>
                        <textarea id="notes" name="notes" placeholder="Optional...">{{ old('notes', $transport->notes) }}</textarea>
                    </div>
                </div>
                @if(!$transport->exists)
                    <div class="form-actions">
                        <a href="{{ route('transport.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Transport</button>
                    </div>
                @endif
            </div>
        </div>

        @if($transport->exists)
            <div class="card">
                <div class="card-head">
                    <div class="card-title">Vehicle &amp; Trip / Invoice Details ({{ $transport->trip_no }})</div>
                    <a class="btn btn-outline btn-sm" href="{{ route('transport.print', $transport) }}" target="_blank">Print Invoice</a>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="field">
                            <label for="vehicle_id">Vehicle (Gari)</label>
                            <select id="vehicle_id" name="vehicle_id">
                                <option value="">— Select Vehicle —</option>
                                @foreach($vehicles as $v)
                                    <option value="{{ $v->id }}" @selected(old('vehicle_id', $transport->vehicle_id) == $v->id)>{{ $v->vehicle_no }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="job_order_id">Job Order</label>
                            <select id="job_order_id" name="job_order_id">
                                <option value="">— None —</option>
                                @foreach($orders as $o)
                                    <option value="{{ $o->id }}" @selected(old('job_order_id', $transport->job_order_id) == $o->id)>{{ $o->order_no }}@if($o->customer) ({{ $o->customer->name }})@endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="driver_name">Driver Name</label>
                            <input type="text" id="driver_name" name="driver_name" value="{{ old('driver_name', $transport->driver_name) }}" placeholder="Driver name">
                        </div>
                        <div class="field">
                            <label for="driver_phone">Driver Phone</label>
                            <input type="text" id="driver_phone" name="driver_phone" value="{{ old('driver_phone', $transport->driver_phone) }}" placeholder="03XX-XXXXXXX">
                        </div>
                        <div class="field">
                            <label for="from_location">From Location</label>
                            <input type="text" id="from_location" name="from_location" value="{{ old('from_location', $transport->from_location) }}" placeholder="e.g. KICT">
                        </div>
                        <div class="field">
                            <label for="to_location">To Location</label>
                            <input type="text" id="to_location" name="to_location" value="{{ old('to_location', $transport->to_location) }}" placeholder="e.g. GABD-250">
                        </div>
                        <div class="field">
                            <label for="trip_date">Trip Date</label>
                            <input type="date" id="trip_date" name="trip_date" value="{{ old('trip_date', $transport->trip_date ? \Illuminate\Support\Carbon::parse($transport->trip_date)->format('Y-m-d') : '') }}">
                        </div>
                        <div class="field">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                @foreach($statuses as $st)
                                    <option value="{{ $st }}" @selected(old('status', $transport->status) === $st)>{{ status_label($st) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="fare_amount">Fare Amount (PKR)</label>
                            <input type="number" step="0.01" min="0" id="fare_amount" name="fare_amount" value="{{ old('fare_amount', $transport->fare_amount) }}">
                        </div>
                        <div class="field">
                            <label for="diesel_amount">Diesel Amount (PKR)</label>
                            <input type="number" step="0.01" min="0" id="diesel_amount" name="diesel_amount" value="{{ old('diesel_amount', $transport->diesel_amount) }}">
                        </div>
                        <div class="field">
                            <label for="other_expense">Other Expense (PKR)</label>
                            <input type="number" step="0.01" min="0" id="other_expense" name="other_expense" value="{{ old('other_expense', $transport->other_expense) }}">
                        </div>
                    </div>
                    <div class="form-actions">
                        <a href="{{ route('transport.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Transport</button>
                    </div>
                </div>
            </div>
        @endif
    </form>
@endsection
