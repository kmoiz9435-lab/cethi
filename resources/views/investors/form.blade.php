@extends('layouts.app')

@section('title', $investor->exists ? 'Edit Investor' : 'New Investor')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $investor->exists ? 'Edit Investor' : 'New Investor' }}</h2>
            <p>Investor ki maloomat darj karein. Paisa lene/dene ki entries profile ke andar se hongi.</p>
        </div>
        <div class="head-actions">
            <a href="{{ $investor->exists ? route('investors.show', $investor) : route('investors.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $investor->exists ? route('investors.update', $investor) : route('investors.store') }}">
                @csrf
                @if($investor->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Investor Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $investor->name) }}" required>
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $investor->phone) }}">
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $investor->email) }}">
                        @error('email') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address" value="{{ old('address', $investor->address) }}">
                    </div>
                    <div class="field">
                        <label for="opening_balance">Opening Balance (PKR)</label>
                        <input type="number" step="0.01" id="opening_balance" name="opening_balance" value="{{ old('opening_balance', $investor->opening_balance ?? 0) }}" placeholder="0">
                        @error('opening_balance') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field col-2">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes">{{ old('notes', $investor->notes) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ $investor->exists ? route('investors.show', $investor) : route('investors.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $investor->exists ? 'Update Investor' : 'Save Investor' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
