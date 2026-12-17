@extends('layouts.app')

@section('title', 'Change Password')

@section('content')
    <div class="page-head">
        <div>
            <h2>Change Password</h2>
            <p>Apna login password yahan se change karein.</p>
        </div>
    </div>

    <div class="card" style="max-width:520px">
        <div class="card-body">
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <div class="field" style="margin-bottom:13px">
                    <label for="current_password">Current Password <span class="req">*</span></label>
                    <input type="password" id="current_password" name="current_password" required>
                    @error('current_password') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div class="field" style="margin-bottom:13px">
                    <label for="password">New Password <span class="req">*</span></label>
                    <input type="password" id="password" name="password" required>
                    <div class="hint">Kam az kam 6 characters.</div>
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirm New Password <span class="req">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required>
                </div>
                <div class="form-actions">
                    <a href="{{ route('dashboard') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
@endsection
