@extends('layouts.app')

@section('title', $vehicle->exists ? 'Edit Vehicle' : 'New Vehicle')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $vehicle->exists ? 'Edit Vehicle' : 'New Vehicle' }}</h2>
            <p>Gaari / trailer ki maloomat.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('vehicles.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $vehicle->exists ? route('vehicles.update', $vehicle) : route('vehicles.store') }}">
                @csrf
                @if($vehicle->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="vehicle_no">Vehicle No. <span class="req">*</span></label>
                        <input type="text" id="vehicle_no" name="vehicle_no" value="{{ old('vehicle_no', $vehicle->vehicle_no) }}" required placeholder="e.g. TKA-1234">
                        @error('vehicle_no') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="type">Type</label>
                        <input type="text" id="type" name="type" value="{{ old('type', $vehicle->type) }}" placeholder="e.g. 40ft Trailer, Truck, Prime Mover">
                    </div>
                    <div class="field">
                        <label for="model">Model</label>
                        <input type="text" id="model" name="model" value="{{ old('model', $vehicle->model) }}" placeholder="e.g. Hino 2020">
                    </div>
                    <div class="field">
                        <label for="ownership">Ownership <span class="req">*</span></label>
                        <select id="ownership" name="ownership" required>
                            <option value="company" @selected(old('ownership', $vehicle->ownership ?? 'company') === 'company')>Company</option>
                            <option value="rented" @selected(old('ownership', $vehicle->ownership) === 'rented')>Rented</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="owner_name">Owner Name (agar rented)</label>
                        <input type="text" id="owner_name" name="owner_name" value="{{ old('owner_name', $vehicle->owner_name) }}">
                    </div>
                    <div class="field">
                        <label>Status</label>
                        <label style="display:flex; align-items:center; gap:8px; padding:9px 0; font-weight:600; font-size:13px">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $vehicle->exists ? $vehicle->is_active : true))> Active vehicle
                        </label>
                    </div>
                    <div class="field col-2">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes">{{ old('notes', $vehicle->notes) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('vehicles.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $vehicle->exists ? 'Update Vehicle' : 'Save Vehicle' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
