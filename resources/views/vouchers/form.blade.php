@extends('layouts.app')

@section('title', $voucher->exists ? 'Edit ' . $voucher->typeLabel($voucher->type) : 'New Voucher')

@section('content')
    <style>
        .dir-option { display:inline-flex; align-items:center; gap:8px; padding:9px 14px; border:1px solid #d9e0ec; border-radius:10px; cursor:pointer; background:#fff; font-weight:600; font-size:0.875rem; }
        .dir-option:has(input:checked) { border-color:#0f766e; background:#ecfdf5; color:#0f766e; }
        .dir-option small { font-weight:400; color:#64748b; }
    </style>

    <div class="page-head">
        <div>
            <h2>{{ $voucher->exists ? 'Edit ' . $voucher->typeLabel($voucher->type) . ' ' . $voucher->voucher_no : 'Create Voucher' }}</h2>
            <p>IN = payment leni hai (paise aaye), OUT = payment deni hai (paise gaye). Account select karein jisme leni/deni hai.</p>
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

                <div class="field" style="margin-bottom:16px;">
                    <label>Voucher Direction <span class="req">*</span></label>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <label class="dir-option">
                            <input type="radio" name="type" value="receipt" @checked(old('type', $voucher->type) === 'receipt') required>
                            <span>IN &mdash; Receipt <small>(leni hai)</small></span>
                        </label>
                        <label class="dir-option">
                            <input type="radio" name="type" value="payment" @checked(old('type', $voucher->type) === 'payment')>
                            <span>OUT &mdash; Payment <small>(deni hai)</small></span>
                        </label>
                        <label class="dir-option">
                            <input type="radio" name="type" value="journal" @checked(old('type', $voucher->type) === 'journal')>
                            <span>Journal <small>(adjustment)</small></span>
                        </label>
                    </div>
                </div>

                <div class="form-grid cols-3">
                    <div class="field">
                        <label for="voucher_date">Voucher Date <span class="req">*</span></label>
                        <input type="date" id="voucher_date" name="voucher_date" required value="{{ old('voucher_date', $voucher->voucher_date ? \Illuminate\Support\Carbon::parse($voucher->voucher_date)->toDateString() : now()->toDateString()) }}">
                    </div>
                    <div class="field">
                        <label for="amount">Amount (PKR) <span class="req">*</span></label>
                        <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount', $voucher->amount) }}" placeholder="e.g. 25000">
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
                        <label for="account_id"><span id="accountLabel">Receive In Account</span></label>
                        <select id="account_id" name="account_id">
                            <option value="">-- Select Account --</option>
                            @foreach($accounts as $a)
                                <option value="{{ $a->id }}" @selected(old('account_id', $voucher->account_id) == $a->id)>{{ $a->code }} – {{ $a->title }}@if($a->category) ({{ $a->category->name }})@endif</option>
                            @endforeach
                        </select>
                        @if($accounts->isEmpty())
                            <div class="muted small">Abhi koi account nahi bana. Pehle <a class="link" href="{{ route('accounts.index') }}">Chart of Accounts</a> me account add karein.</div>
                        @endif
                    </div>
                    <div class="field">
                        <label for="party"><span id="partyLabel">Received From</span> <span class="req">*</span></label>
                        <input type="text" id="party" name="party" required value="{{ old('party', $voucher->party) }}" placeholder="Jis se leni / jis ko deni hai">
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
                        <label for="investor_id">Investor (optional)</label>
                        <select id="investor_id" name="investor_id">
                            <option value="">-- No Investor --</option>
                            @foreach($investors as $inv)
                                <option value="{{ $inv->id }}" @selected(old('investor_id', $voucher->investor_id) == $inv->id)>{{ $inv->name }}</option>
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
                    <div class="field">
                        <label for="description">Description</label>
                        <input type="text" id="description" name="description" value="{{ old('description', $voucher->description) }}" placeholder="e.g. Bill settlement against JO-0021">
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
            const types = document.querySelectorAll('input[name="type"]');
            const partyLabel = document.getElementById('partyLabel');
            const accountLabel = document.getElementById('accountLabel');
            const party = document.getElementById('party');
            const customer = document.getElementById('customer_id');
            const order = document.getElementById('job_order_id');

            function currentType() {
                const checked = document.querySelector('input[name="type"]:checked');
                return checked ? checked.value : 'receipt';
            }

            function syncType() {
                const type = currentType();
                partyLabel.textContent = type === 'payment' ? 'Paid To' : (type === 'journal' ? 'Account / Party' : 'Received From');
                accountLabel.textContent = type === 'payment' ? 'Pay From Account' : (type === 'journal' ? 'Account (Journal)' : 'Receive In Account');
                party.placeholder = type === 'payment' ? 'Jis ko deni hai (vendor / staff / shipping line...)' : 'Jis se leni hai (customer / party...)';
            }
            types.forEach(t => t.addEventListener('change', syncType));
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

            const investor = document.getElementById('investor_id');
            investor?.addEventListener('change', function () {
                const opt = investor.options[investor.selectedIndex];
                if (opt && opt.value && !party.value.trim()) {
                    party.value = opt.textContent.trim();
                }
            });
        })();
    </script>
@endsection
