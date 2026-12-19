@extends('layouts.app')

@section('title', $voucher->exists ? 'Edit ' . $voucher->typeLabel($voucher->type) : 'New ' . \App\Models\Voucher::typeLabel(old('type', $voucher->type)))

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $voucher->exists ? 'Edit ' . $voucher->typeLabel($voucher->type) . ' ' . $voucher->voucher_no : 'New Voucher' }}</h2>
            <p>Receipt voucher customer se wasooli ke liye, payment voucher kharcha ada karne ke liye.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('vouchers.index', ['type' => $voucher->type]) }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $voucher->exists ? route('vouchers.update', $voucher) : route('vouchers.store') }}">
                @csrf
                @if($voucher->exists) @method('PUT') @endif
                <div class="form-grid cols-3">
                    <div class="field">
                        <label for="type">Voucher Type <span class="req">*</span></label>
                        <select id="type" name="type" required>
                            @foreach($types as $key => $label)
                                <option value="{{ $key }}" @selected(old('type', $voucher->type) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="voucher_date">Voucher Date <span class="req">*</span></label>
                        <input type="date" id="voucher_date" name="voucher_date" required value="{{ old('voucher_date', $voucher->voucher_date ? \Illuminate\Support\Carbon::parse($voucher->voucher_date)->toDateString() : now()->toDateString()) }}">
                    </div>
                    <div class="field">
                        <label for="amount">Amount (PKR) <span class="req">*</span></label>
                        <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount', $voucher->amount) }}">
                    </div>
                    <div class="field col-2">
                        <label for="party"><span id="partyLabel">{{ $voucher->isReceipt() ? 'Received From' : 'Paid To' }}</span> <span class="req">*</span></label>
                        <input type="text" id="party" name="party" required value="{{ old('party', $voucher->party) }}" placeholder="Party ka naam (customer / vendor / shipping line...)">
                    </div>
                    <div class="field">
                        <label for="payment_method">Payment Method <span class="req">*</span></label>
                        <select id="payment_method" name="payment_method" required>
                            @foreach($methods as $m)
                                <option value="{{ $m }}" @selected(old('payment_method', $voucher->payment_method ?? 'Cash') === $m)>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="customer_id">Customer (optional)</label>
                        <select id="customer_id" name="customer_id">
                            <option value="">-- No Customer --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $voucher->customer_id) == $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="job_order_id">Job Order (optional)</label>
                        <select id="job_order_id" name="job_order_id">
                            <option value="">-- General Voucher --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}" data-customer="{{ $o->customer->name ?? '' }}" @selected(old('job_order_id', $voucher->job_order_id) == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="reference">Reference / Cheque No. (optional)</label>
                        <input type="text" id="reference" name="reference" value="{{ old('reference', $voucher->reference) }}" placeholder="Cheque no, bank ref, receipt no...">
                    </div>
                    <div class="field col-2">
                        <label for="description">Description</label>
                        <input type="text" id="description" name="description" value="{{ old('description', $voucher->description) }}" placeholder="e.g. Bill settlement against JO-0021 / Port Qasim charges">
                    </div>
                    <div class="field col-3">
                        <label for="remarks">Remarks</label>
                        <input type="text" id="remarks" name="remarks" value="{{ old('remarks', $voucher->remarks) }}">
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('vouchers.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $voucher->exists ? 'Update Voucher' : 'Save Voucher' }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const type = document.getElementById('type');
            const partyLabel = document.getElementById('partyLabel');
            const party = document.getElementById('party');
            const customer = document.getElementById('customer_id');
            const order = document.getElementById('job_order_id');

            function syncType() {
                partyLabel.textContent = type.value === 'payment' ? 'Paid To' : 'Received From';
            }
            type.addEventListener('change', syncType);
            syncType();

            order.addEventListener('change', function () {
                const opt = order.options[order.selectedIndex];
                const name = opt ? (opt.dataset.customer || '') : '';
                if (name && !party.value.trim()) {
                    party.value = name;
                }
            });

            customer.addEventListener('change', function () {
                const opt = customer.options[customer.selectedIndex];
                if (opt && opt.value && !party.value.trim()) {
                    party.value = opt.textContent.trim();
                }
            });
        })();
    </script>
@endsection
