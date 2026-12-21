@extends('layouts.app')

@section('title', $member->exists ? 'Edit Staff Member' : 'New Staff Member')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $member->exists ? 'Edit Staff Member' : 'New Staff Member' }}</h2>
            <p>Employee ki maloomat aur salary.</p>
        </div>
        <div class="head-actions">
            <a href="{{ $member->exists ? route('staff.show', $member) : route('staff.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $member->exists ? route('staff.update', $member) : route('staff.store') }}">
                @csrf
                @if($member->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Full Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $member->name) }}" required>
                    </div>
                    <div class="field">
                        <label for="designation">Designation</label>
                        <input type="text" id="designation" name="designation" value="{{ old('designation', $member->designation) }}" placeholder="e.g. Driver, Accountant, Loader">
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone) }}">
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $member->email) }}">
                        @error('email') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="joining_date">Joining Date</label>
                        <input type="date" id="joining_date" name="joining_date" value="{{ old('joining_date', $member->joining_date ? \Illuminate\Support\Carbon::parse($member->joining_date)->toDateString() : '') }}">
                    </div>
                    <div class="field">
                        <label for="salary">Monthly Salary (PKR) <span class="req">*</span></label>
                        <input type="number" id="salary" name="salary" min="0" step="0.01" required value="{{ old('salary', $member->salary ?? 0) }}">
                    </div>
                    @if(! $member->exists)
                        <div class="field">
                            <label for="portal_password">Portal Password (Optional — Email zaroori hai)</label>
                            <input type="password" id="portal_password" name="portal_password" placeholder="Staff portal login ke liye">
                        </div>
                    @endif
                    <div class="field col-2">
                        <label for="address">Address</label>
                        <textarea id="address" name="address">{{ old('address', $member->address) }}</textarea>
                    </div>
                    <div class="field">
                        <label>Status</label>
                        <label style="display:flex; align-items:center; gap:8px; padding:9px 0; font-weight:600; font-size:13px">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $member->exists ? $member->is_active : true))> Active employee
                        </label>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ $member->exists ? route('staff.show', $member) : route('staff.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $member->exists ? 'Update Staff Member' : 'Save Staff Member' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
