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

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $transport->exists ? route('transport.update', $transport) : route('transport.store') }}">
                @csrf
                @if($transport->exists) @method('PUT') @endif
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
                <div class="form-actions">
                    <a href="{{ route('transport.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $transport->exists ? 'Update Transport' : 'Save Transport' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
