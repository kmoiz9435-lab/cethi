@extends('layouts.app')

@section('title', $line->exists ? 'Edit Shipping Line' : 'New Shipping Line')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $line->exists ? 'Edit Shipping Line' : 'New Shipping Line' }}</h2>
            <p>Container shipping line ki maloomat (Maersk, MSC, CMA CGM, Hapag-Lloyd, COSCO, etc.).</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('shipping-lines.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <form method="POST" action="{{ $line->exists ? route('shipping-lines.update', $line) : route('shipping-lines.store') }}">
        @csrf
        @if($line->exists) @method('PUT') @endif

        <div class="card" style="margin-bottom:16px">
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Shipping Line Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $line->name) }}" required placeholder="e.g. Maersk Line">
                        @error('name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="contact_person">Contact Person</label>
                        <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $line->contact_person) }}">
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $line->phone) }}">
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $line->email) }}">
                        @error('email') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="opening_balance">Opening Balance (PKR)</label>
                        <input type="number" step="0.01" id="opening_balance" name="opening_balance" value="{{ old('opening_balance', $line->opening_balance ?? 0) }}" placeholder="0">
                        @error('opening_balance') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="field col-2">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes">{{ old('notes', $line->notes) }}</textarea>
                    </div>
                </div>
                @if(!$line->exists)
                    <div class="form-actions">
                        <a href="{{ route('shipping-lines.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Shipping Line</button>
                    </div>
                @endif
            </div>
        </div>

        @if($line->exists)
            @forelse($line->deposits as $dep)
                <div class="card" style="margin-bottom:16px">
                    <div class="card-head">
                        <div class="card-title">
                            Deposit {{ $dep->deposit_no }}
                            @if($dep->jobOrder)
                                <span class="muted small" style="font-weight:400">&middot; Job Order: <a class="link" href="{{ route('job-orders.show', $dep->jobOrder) }}">{{ $dep->jobOrder->order_no }}</a></span>
                            @endif
                        </div>
                        <a class="btn btn-outline btn-sm" href="{{ route('deposits.show', $dep) }}">View Deposit</a>
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div class="field">
                                <label for="dep_container_no_{{ $dep->id }}">Container No.</label>
                                <input type="text" id="dep_container_no_{{ $dep->id }}" name="deposits[{{ $dep->id }}][container_no]" value="{{ old("deposits.{$dep->id}.container_no", $dep->container_no) }}" placeholder="e.g. EITU0062270">
                            </div>
                            <div class="field">
                                <label for="dep_container_size_{{ $dep->id }}">Container Size</label>
                                <input type="text" id="dep_container_size_{{ $dep->id }}" name="deposits[{{ $dep->id }}][container_size]" value="{{ old("deposits.{$dep->id}.container_size", $dep->container_size) }}" placeholder="e.g. 40ft">
                            </div>
                            <div class="field">
                                <label for="dep_deposit_date_{{ $dep->id }}">Deposit Date</label>
                                <input type="date" id="dep_deposit_date_{{ $dep->id }}" name="deposits[{{ $dep->id }}][deposit_date]" value="{{ old("deposits.{$dep->id}.deposit_date", $dep->deposit_date ? \Illuminate\Support\Carbon::parse($dep->deposit_date)->format('Y-m-d') : '') }}">
                            </div>
                            <div class="field">
                                <label for="dep_deposit_amount_{{ $dep->id }}">Deposited Amount (PKR) <span class="req">*</span></label>
                                <input type="number" step="0.01" min="0" id="dep_deposit_amount_{{ $dep->id }}" name="deposits[{{ $dep->id }}][deposit_amount]" value="{{ old("deposits.{$dep->id}.deposit_amount", $dep->deposit_amount) }}" required>
                            </div>
                            <div class="field">
                                <label for="dep_refund_amount_{{ $dep->id }}">Refunded Amount (PKR)</label>
                                <input type="number" step="0.01" min="0" id="dep_refund_amount_{{ $dep->id }}" name="deposits[{{ $dep->id }}][refund_amount]" value="{{ old("deposits.{$dep->id}.refund_amount", $dep->refund_amount) }}">
                            </div>
                            <div class="field">
                                <label for="dep_refund_date_{{ $dep->id }}">Refund Date</label>
                                <input type="date" id="dep_refund_date_{{ $dep->id }}" name="deposits[{{ $dep->id }}][refund_date]" value="{{ old("deposits.{$dep->id}.refund_date", $dep->refund_date ? \Illuminate\Support\Carbon::parse($dep->refund_date)->format('Y-m-d') : '') }}">
                            </div>
                            <div class="field">
                                <label for="dep_status_{{ $dep->id }}">Status</label>
                                <select id="dep_status_{{ $dep->id }}" name="deposits[{{ $dep->id }}][status]">
                                    @foreach(['pending' => 'Pending', 'partial' => 'Partial', 'refunded' => 'Refunded', 'deducted' => 'Deducted'] as $stVal => $stLabel)
                                        <option value="{{ $stVal }}" @selected(old("deposits.{$dep->id}.status", $dep->status) === $stVal)>{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="dep_remarks_{{ $dep->id }}">Remarks</label>
                                <input type="text" id="dep_remarks_{{ $dep->id }}" name="deposits[{{ $dep->id }}][remarks]" value="{{ old("deposits.{$dep->id}.remarks", $dep->remarks) }}" placeholder="Notes...">
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card" style="margin-bottom:16px">
                    <div class="card-body muted">Is shipping line ka koi deposit record nahi hai.</div>
                </div>
            @endforelse

            <div class="card">
                <div class="card-body">
                    <div class="form-actions" style="margin-top:0">
                        <a href="{{ route('shipping-lines.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Shipping Line</button>
                    </div>
                </div>
            </div>
        @endif
    </form>
@endsection
