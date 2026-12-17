@extends('layouts.app')

@section('title', $entry->exists ? 'Edit Port Entry' : 'New Port Entry')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $entry->exists ? 'Edit Port Entry ' . $entry->entry_no : 'New Port Entry' }}</h2>
            <p>Gate in / gate out / empty return ya koi aur port entry record karein.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('port.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $entry->exists ? route('port.update', $entry) : route('port.store') }}">
                @csrf
                @if($entry->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="entry_type">Entry Type <span class="req">*</span></label>
                        <select id="entry_type" name="entry_type" required>
                            @foreach($types as $tp)
                                <option value="{{ $tp }}" @selected(old('entry_type', $entry->entry_type) === $tp)>{{ status_label($tp) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="entry_date">Entry Date <span class="req">*</span></label>
                        <input type="date" id="entry_date" name="entry_date" value="{{ old('entry_date', $entry->entry_date ? \Illuminate\Support\Carbon::parse($entry->entry_date)->toDateString() : now()->toDateString()) }}" required>
                    </div>
                    <div class="field">
                        <label for="container_no">Container No.</label>
                        <input type="text" id="container_no" name="container_no" value="{{ old('container_no', $entry->container_no) }}" placeholder="e.g. MSCU1234567" style="text-transform:uppercase">
                    </div>
                    <div class="field">
                        <label for="shipping_line_id">Shipping Line</label>
                        <select id="shipping_line_id" name="shipping_line_id">
                            <option value="">-- Select Shipping Line --</option>
                            @foreach($lines as $l)
                                <option value="{{ $l->id }}" @selected(old('shipping_line_id', $entry->shipping_line_id) == $l->id)>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="job_order_id">Job Order (optional)</label>
                        <select id="job_order_id" name="job_order_id">
                            <option value="">-- Link Job Order --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}" @selected(old('job_order_id', $entry->job_order_id) == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="port_name">Port Name</label>
                        <input type="text" id="port_name" name="port_name" value="{{ old('port_name', $entry->port_name) }}" placeholder="e.g. Karachi Port, QICT, Port Qasim">
                    </div>
                    <div class="field">
                        <label for="charges">Charges (PKR)</label>
                        <input type="number" id="charges" name="charges" min="0" step="0.01" value="{{ old('charges', $entry->charges ?? 0) }}">
                    </div>
                    <div class="field col-2">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Tafseel...">{{ old('description', $entry->description) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('port.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $entry->exists ? 'Update Port Entry' : 'Save Port Entry' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
