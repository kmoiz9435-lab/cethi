@extends('layouts.app')

@section('title', $company->exists ? 'Edit Insurance Company' : 'New Insurance Company')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $company->exists ? 'Edit Insurance Company' : 'New Insurance Company' }}</h2>
            <p>Insurance company ki details aur default commission percentage.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('insurance-companies.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $company->exists ? route('insurance-companies.update', $company) : route('insurance-companies.store') }}">
                @csrf
                @if($company->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Company Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $company->name) }}" placeholder="e.g. Shaheen Insurance Pvt Ltd" required>
                        @error('name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="default_commission_pct">Default Commission (%)</label>
                        <input type="number" id="default_commission_pct" name="default_commission_pct" min="0" max="100" step="0.01" value="{{ old('default_commission_pct', $company->default_commission_pct ?? 0) }}" placeholder="e.g. 10">
                        @error('default_commission_pct') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="contact_person">Contact Person</label>
                        <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $company->contact_person) }}">
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $company->phone) }}" placeholder="03XX-XXXXXXX">
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $company->email) }}">
                    </div>
                    <div class="field">
                        <label for="payment_account">Bank / Cash</label>
                        <select id="payment_account" name="payment_account">
                            <option value="">-- Select Bank / Cash --</option>
                            <option value="Cash" @selected(old('payment_account', $company->payment_account) === 'Cash')>Cash</option>
                            @foreach(\App\Models\Account::where('is_active', true)->orderBy('title')->get() as $acc)
                                <option value="{{ $acc->title }}" @selected(old('payment_account', $company->payment_account) === $acc->title)>{{ $acc->title }} ({{ $acc->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field col-2">
                        <label for="notes">Notes (optional)</label>
                        <textarea id="notes" name="notes" placeholder="Optional...">{{ old('notes', $company->notes) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('insurance-companies.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $company->exists ? 'Update Company' : 'Save Company' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
