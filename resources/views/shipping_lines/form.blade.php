@extends('layouts.app')

@section('title', $line->exists ? 'Edit Shipping Line' : 'New Shipping Line')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $line->exists ? 'Edit Shipping Line' : 'New Shipping Line' }}</h2>
            <p>Container shipping line ki maloomat (Maersk, MSC, CMA CGM, Hapag-Lloyd, COSCO, etc.).</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('shipping-lines.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $line->exists ? route('shipping-lines.update', $line) : route('shipping-lines.store') }}">
                @csrf
                @if($line->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Shipping Line Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $line->name) }}" required placeholder="e.g. Maersk Line">
                        @error('name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="contact_person">Contact Person</label>
                        <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $line->contact_person) }}">
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $line->phone) }}">
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $line->email) }}">
                        @error('email') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field col-2">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes">{{ old('notes', $line->notes) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('shipping-lines.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $line->exists ? 'Update Shipping Line' : 'Save Shipping Line' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
