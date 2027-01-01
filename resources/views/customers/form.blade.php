@extends('layouts.app')

@section('title', $customer->exists ? 'Edit Customer' : 'New Customer')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $customer->exists ? 'Edit Customer' : 'New Customer' }}</h2>
            <p>{{ $customer->exists ? 'Customer ki maloomat update karein.' : 'Naye customer ki maloomat darj karein.' }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('customers.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
                @csrf
                @if($customer->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Customer Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $customer->name) }}" required placeholder="e.g. Ahmed Traders">
                        @error('name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="company">Company (optional)</label>
                        <input type="text" id="company" name="company" value="{{ old('company', $customer->company) }}" placeholder="Company ka naam">
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" placeholder="03xx-xxxxxxx">
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $customer->email) }}" placeholder="customer@example.com">
                        @error('email') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="opening_balance">Opening Balance (PKR)</label>
                        <input type="number" step="0.01" id="opening_balance" name="opening_balance" value="{{ old('opening_balance', $customer->opening_balance ?? 0) }}" placeholder="0">
                        @error('opening_balance') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field col-2">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" placeholder="Poora pata...">{{ old('address', $customer->address) }}</textarea>
                    </div>
                    <div class="field col-2">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" placeholder="Koi khaas baat...">{{ old('notes', $customer->notes) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ $customer->exists ? route('customers.show', $customer) : route('customers.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $customer->exists ? 'Update Customer' : 'Save Customer' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
