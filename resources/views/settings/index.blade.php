@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="page-head">
        <div>
            <h2>Settings</h2>
            <p>Company ki maloomat aur system users (sirf Admin).</p>
        </div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'company']) Company Information</div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.company') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field col-2">
                            <label for="company_name">Company Name <span class="req">*</span></label>
                            <input type="text" id="company_name" name="company_name" value="{{ old('company_name', $company['company_name']) }}" required>
                        </div>
                        <div class="field">
                            <label for="company_phone">Phone</label>
                            <input type="text" id="company_phone" name="company_phone" value="{{ old('company_phone', $company['company_phone']) }}">
                        </div>
                        <div class="field">
                            <label for="company_email">Email</label>
                            <input type="email" id="company_email" name="company_email" value="{{ old('company_email', $company['company_email']) }}">
                        </div>
                        <div class="field col-2">
                            <label for="company_address">Address</label>
                            <textarea id="company_address" name="company_address">{{ old('company_address', $company['company_address']) }}</textarea>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save Company Info</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'key']) Security</div>
            </div>
            <div class="card-body">
                <p class="muted" style="margin-bottom:12px">Apna login password change karne ke liye niche button dabayein.</p>
                <a href="{{ route('password.form') }}" class="btn btn-dark">@include('partials.icon', ['name' => 'key']) Change My Password</a>
                <div class="dl" style="grid-template-columns:1fr; margin-top:16px">
                    <div class="dl-item" style="border-bottom:none">
                        <div class="dt">Logged in as</div>
                        <div class="dd">{{ auth()->user()->name }} ({{ auth()->user()->email }})</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'customers']) Users</div>
            <a href="#addUser" class="btn btn-primary btn-sm no-print" onclick="document.getElementById('addUser').scrollIntoView({behavior:'smooth'}); return false;">+ Add User</a>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td class="muted">{{ $loop->iteration }}</td>
                            <td class="strong">{{ $u->name }} @if($u->id === auth()->id())<span class="muted small">(You)</span>@endif</td>
                            <td>{{ $u->email }}</td>
                            <td><span class="badge badge-role-{{ $u->role }}">{{ $u->roleLabel() }}</span></td>
                            <td class="nowrap">{{ $u->created_at ? $u->created_at->format('d M Y') : '-' }}</td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-icon btn-sm" href="{{ route('settings.users.edit', $u) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                    @if($u->id !== auth()->id())
                                        <form class="inline" method="POST" action="{{ route('settings.users.destroy', $u) }}" data-confirm="User {{ $u->email }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card" id="addUser">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'plus']) Add New User</div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('settings.users.store') }}">
                @csrf
                <div class="form-grid cols-4">
                    <div class="field">
                        <label for="name">Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required>
                    </div>
                    <div class="field">
                        <label for="email">Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="field">
                        <label for="role">Role <span class="req">*</span></label>
                        <select id="role" name="role" required>
                            <option value="staff" @selected(old('role') === 'staff')>Staff (view only)</option>
                            <option value="accountant" @selected(old('role') === 'accountant')>Accountant (data entry)</option>
                            <option value="admin" @selected(old('role') === 'admin')>Admin (full access)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="password">Password <span class="req">*</span></label>
                        <input type="text" id="password" name="password" required placeholder="Min 6 characters">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
            <p class="muted small" style="margin-top:10px"><b>Roles:</b> Admin = sab kuch + settings/users · Accountant = saara data entry, refund, payments, reports (settings nahi) · Staff = sirf dekh sakta hai (view only).</p>
        </div>
    </div>
@endsection
