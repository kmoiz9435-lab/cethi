@extends('layouts.app')

@section('title', $deposit->exists ? 'Edit Deposit' : 'New Security Deposit')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $deposit->exists ? 'Edit Deposit ' . $deposit->deposit_no : 'New Security Deposit' }}</h2>
            <p>Shipping line ko jama ki gayi security deposit ka record banayein.</p>
        </div>
        <div class="head-actions">
            <a href="{{ $deposit->exists ? route('deposits.show', $deposit) : route('deposits.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    @if($lines->isEmpty())
        <div class="alert alert-info">
            <span>Pehle shipping line add karein (Maersk, MSC, etc.), phir deposit record hoga.</span>
            <a href="{{ route('shipping-lines.create') }}" class="btn btn-dark btn-sm">Add Shipping Line</a>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $deposit->exists ? route('deposits.update', $deposit) : route('deposits.store') }}">
                @csrf
                @if($deposit->exists) @method('PUT') @endif
                <div class="form-grid">
                    <div class="field">
                        <label for="shipping_line_id">Shipping Line <span class="req">*</span></label>
                        <select id="shipping_line_id" name="shipping_line_id" required>
                            <option value="">-- Select Shipping Line --</option>
                            @foreach($lines as $l)
                                <option value="{{ $l->id }}" @selected(old('shipping_line_id', $deposit->shipping_line_id) == $l->id)>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="container_no">Container No. <span class="req">*</span></label>
                        <input type="text" id="container_no" name="container_no" value="{{ old('container_no', $deposit->container_no) }}" required placeholder="e.g. MSCU1234567" style="text-transform:uppercase">
                        @error('container_no') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="container_size">Container Size</label>
                        <select id="container_size" name="container_size">
                            <option value="">-- Select Size --</option>
                            @foreach($sizes as $sz)
                                <option value="{{ $sz }}" @selected(old('container_size', $deposit->container_size) === $sz)>{{ $sz }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="job_order_id">Job Order (optional)</label>
                        <select id="job_order_id" name="job_order_id">
                            <option value="">-- Link Job Order --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}" @selected(old('job_order_id', $deposit->job_order_id) == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                            @endforeach
                        </select>
                        <div class="hint">Deposit kisi job order ka hissa ho to link karein.</div>
                    </div>
                    <div class="field">
                        <label for="deposit_amount">Deposit Amount (PKR) <span class="req">*</span></label>
                        <input type="number" id="deposit_amount" name="deposit_amount" min="0" step="0.01" value="{{ old('deposit_amount', $deposit->deposit_amount) }}" required placeholder="e.g. 250000">
                    </div>
                    <div class="field">
                        <label for="deposit_date">Deposit Date <span class="req">*</span></label>
                        <input type="date" id="deposit_date" name="deposit_date" value="{{ old('deposit_date', $deposit->deposit_date ? \Illuminate\Support\Carbon::parse($deposit->deposit_date)->toDateString() : now()->toDateString()) }}" required>
                    </div>
                    <div class="field col-2">
                        <label for="remarks">Remarks (optional)</label>
                        <textarea id="remarks" name="remarks" placeholder="Jaise: booking no, cheque no, ya koi baat...">{{ old('remarks', $deposit->remarks) }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ $deposit->exists ? route('deposits.show', $deposit) : route('deposits.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $deposit->exists ? 'Update Deposit' : 'Save Deposit (Pending)' }}</button>
                </div>
            </form>
        </div>
    </div>

    @if(! $deposit->exists)
        <div class="alert alert-info" style="margin-top:4px">
            <span>Naya deposit "Pending" status ke saath save hoga. Jab empty container shipping line ko wapas jaye aur refund mile to deposit khol kar "Empty Return / Refund" record karein.</span>
        </div>
    @endif
@endsection
