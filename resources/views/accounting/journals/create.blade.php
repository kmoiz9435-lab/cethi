@extends('layouts.app')

@section('title', 'Journal Voucher (JV)')

@section('content')
    <div class="page-head">
        <div>
            <h2>Journal Voucher (JV)</h2>
            <div class="sub">Party to Party, Bank to Bank, Bank to Cash, Cash to Customer transfers</div>
        </div>
        <div class="head-actions">
            <a class="btn btn-outline" href="{{ route('vouchers.index') }}">All Vouchers</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('accounting.journals.store') }}">
                @csrf
                <div class="form-grid cols-4">
                    <div class="field">
                        <label for="voucher_date">JV Date <span class="req">*</span></label>
                        <input type="date" id="voucher_date" name="voucher_date" required value="{{ old('voucher_date', now()->toDateString()) }}">
                        @error('voucher_date') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="transfer_type">Transfer Type <span class="req">*</span></label>
                        <select id="transfer_type" name="transfer_type" required>
                            <option value="Party to Party" @selected(old('transfer_type') === 'Party to Party')>Party to Party</option>
                            <option value="Bank to Bank" @selected(old('transfer_type') === 'Bank to Bank')>Bank to Bank</option>
                            <option value="Bank to Cash" @selected(old('transfer_type') === 'Bank to Cash')>Bank to Cash</option>
                            <option value="Cash to Bank" @selected(old('transfer_type') === 'Cash to Bank')>Cash to Bank</option>
                            <option value="Cash to Customer" @selected(old('transfer_type') === 'Cash to Customer')>Cash to Customer</option>
                            <option value="Bank to Customer" @selected(old('transfer_type') === 'Bank to Customer')>Bank to Customer</option>
                            <option value="Customer to Cash/Bank" @selected(old('transfer_type') === 'Customer to Cash/Bank')>Customer to Cash / Bank</option>
                            <option value="General JV" @selected(old('transfer_type') === 'General JV')>General JV</option>
                        </select>
                        @error('transfer_type') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                <div style="display:grid;grid-template-columns:1fr auto 1fr;gap:16px;align-items:center;margin:16px 0;padding:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
                    <div class="field" style="margin:0;">
                        <label for="from_party" style="color:#b91c1c;">From — Yahan se Paise Jayenge (Credit) <span class="req">*</span></label>
                        <select id="from_party" name="from_party" required>
                            <option value="">-- Select From Account / Party --</option>
                            <optgroup label="Cash &amp; Bank Accounts">
                                @foreach($accounts as $acc)
                                    <option value="Account: {{ $acc->name }}" @selected(old('from_party') === "Account: {$acc->name}")>{{ $acc->name }} ({{ ucfirst($acc->type ?? 'account') }})</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Customers (Parties)">
                                @foreach($customers as $c)
                                    <option value="Customer: {{ $c->name }}" @selected(old('from_party') === "Customer: {$c->name}")>{{ $c->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Investors">
                                @foreach($investors as $inv)
                                    <option value="Investor: {{ $inv->name }}" @selected(old('from_party') === "Investor: {$inv->name}")>{{ $inv->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Staff">
                                @foreach($staff as $st)
                                    <option value="Staff: {{ $st->name }}" @selected(old('from_party') === "Staff: {$st->name}")>{{ $st->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Shipping Lines">
                                @foreach($shippingLines as $sl)
                                    <option value="Shipping Line: {{ $sl->name }}" @selected(old('from_party') === "Shipping Line: {$sl->name}")>{{ $sl->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('from_party') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div style="font-size:24px;font-weight:700;color:#0f766e;padding-top:18px;">&rarr;</div>

                    <div class="field" style="margin:0;">
                        <label for="to_party" style="color:#047857;">To — Yahan Paise Aayenge (Debit) <span class="req">*</span></label>
                        <select id="to_party" name="to_party" required>
                            <option value="">-- Select To Account / Party --</option>
                            <optgroup label="Cash &amp; Bank Accounts">
                                @foreach($accounts as $acc)
                                    <option value="Account: {{ $acc->name }}" @selected(old('to_party') === "Account: {$acc->name}")>{{ $acc->name }} ({{ ucfirst($acc->type ?? 'account') }})</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Customers (Parties)">
                                @foreach($customers as $c)
                                    <option value="Customer: {{ $c->name }}" @selected(old('to_party') === "Customer: {$c->name}")>{{ $c->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Investors">
                                @foreach($investors as $inv)
                                    <option value="Investor: {{ $inv->name }}" @selected(old('to_party') === "Investor: {$inv->name}")>{{ $inv->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Staff">
                                @foreach($staff as $st)
                                    <option value="Staff: {{ $st->name }}" @selected(old('to_party') === "Staff: {$st->name}")>{{ $st->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Shipping Lines">
                                @foreach($shippingLines as $sl)
                                    <option value="Shipping Line: {{ $sl->name }}" @selected(old('to_party') === "Shipping Line: {$sl->name}")>{{ $sl->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('to_party') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                </div>

                    <div class="field">
                        <label for="amount">Amount (PKR) <span class="req">*</span></label>
                        <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount') }}" placeholder="e.g. 50000">
                        @error('amount') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="reference">Reference / Cheque No.</label>
                        <input type="text" id="reference" name="reference" value="{{ old('reference') }}" placeholder="Optional...">
                    </div>

                    <div class="field col-2">
                        <label for="notes">Narration / Details</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Transfer ki tafseel...">
                    </div>
                </div>

                <div class="form-actions" style="margin-top:16px;">
                    <button type="submit" class="btn btn-primary">Save Journal Voucher (JV)</button>
                </div>
            </form>
        </div>
    </div>
@endsection
