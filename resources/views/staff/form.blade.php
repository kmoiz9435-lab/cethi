@extends('layouts.app')

@section('title', $member->exists ? 'Edit Staff Member' : 'New Staff Member')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $member->exists ? 'Edit Staff Member' : 'New Staff Member' }}</h2>
            <p>Employee ki maloomat.</p>
        </div>
        <div class="head-actions">
            <a href="{{ $member->exists ? route('staff.show', $member) : route('staff.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <form method="POST" action="{{ $member->exists ? route('staff.update', $member) : route('staff.store') }}">
        @csrf
        @if($member->exists) @method('PUT') @endif

        <div class="card" style="margin-bottom:16px">
            <div class="card-body">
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
                        <label for="opening_balance">Opening Balance (PKR)</label>
                        <input type="number" step="0.01" id="opening_balance" name="opening_balance" value="{{ old('opening_balance', $member->opening_balance ?? 0) }}" placeholder="0">
                        @error('opening_balance') <div class="error-text">{{ $message }}</div> @enderror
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
                @if(! $member->exists)
                    <div class="form-actions">
                        <a href="{{ route('staff.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Staff Member</button>
                    </div>
                @endif
            </div>
        </div>

        @if($member->exists)
            @foreach($member->payments as $pay)
                @php
                    $vMatch = null;
                    if (preg_match('/Voucher\s+([A-Z0-9-]+)/i', (string) $pay->notes, $vm)) {
                        $vMatch = ($linkedVouchers ?? collect())->get($vm[1]);
                    }
                @endphp
                <div class="card" style="margin-bottom:16px">
                    <div class="card-head">
                        <div class="card-title">
                            {{ ucfirst($pay->type) }} Payment
                            @if($vMatch)
                                <span class="badge badge-blue" style="margin-left:6px;">{{ $vMatch->voucher_no }}</span>
                            @endif
                        </div>
                        @if($vMatch)
                            <a href="{{ route('vouchers.edit', $vMatch) }}" class="btn btn-outline btn-sm">Open Voucher</a>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div class="field">
                                <label for="pay_amount_{{ $pay->id }}">Amount (PKR) <span class="req">*</span></label>
                                <input type="number" step="0.01" min="0" id="pay_amount_{{ $pay->id }}" name="payments[{{ $pay->id }}][amount]" value="{{ old("payments.{$pay->id}.amount", $pay->amount) }}" required>
                            </div>
                            <div class="field">
                                <label for="pay_date_{{ $pay->id }}">Date</label>
                                <input type="date" id="pay_date_{{ $pay->id }}" name="payments[{{ $pay->id }}][pay_date]" value="{{ old("payments.{$pay->id}.pay_date", $pay->pay_date ? \Illuminate\Support\Carbon::parse($pay->pay_date)->toDateString() : '') }}">
                            </div>
                            <div class="field col-2">
                                <label for="pay_notes_{{ $pay->id }}">Notes / Voucher Ref</label>
                                <input type="text" id="pay_notes_{{ $pay->id }}" name="payments[{{ $pay->id }}][notes]" value="{{ old("payments.{$pay->id}.notes", $pay->notes) }}">
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="card">
                <div class="card-body">
                    <div class="form-actions" style="margin-top:0">
                        <a href="{{ route('staff.show', $member) }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Staff Member</button>
                    </div>
                </div>
            </div>
        @endif
    </form>
@endsection
