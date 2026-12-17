@extends('layouts.app')

@section('title', 'Edit User')

@section('content')
    <div class="page-head">
        <div>
            <h2>Edit User</h2>
            <p>{{ $user->email }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('settings.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card" style="max-width:640px">
        <div class="card-body">
            <form method="POST" action="{{ route('settings.users.update', $user) }}">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="field">
                        <label for="email">Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                    </div>
                    <div class="field">
                        <label for="role">Role <span class="req">*</span></label>
                        <select id="role" name="role" required>
                            <option value="staff" @selected(old('role', $user->role) === 'staff')>Staff (view only)</option>
                            <option value="accountant" @selected(old('role', $user->role) === 'accountant')>Accountant (data entry)</option>
                            <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin (full access)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="password">New Password (optional)</label>
                        <input type="text" id="password" name="password" placeholder="Khali chhor dein to purana rahega">
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('settings.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>
@endsection
