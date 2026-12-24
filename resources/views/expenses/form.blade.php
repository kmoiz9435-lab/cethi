@extends('layouts.app')

@section('title', $expense->exists ? 'Edit Expense' : 'New Expense')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $expense->exists ? 'Edit Expense ' . $expense->expense_no : 'New Expense' }}</h2>
            <p>Kharcha record karein aur agar kisi job order / gaari se related ho to link karein.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('expenses.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}">
                @csrf
                @if($expense->exists) @method('PUT') @endif
                <div class="form-grid cols-3">
                    <div class="field">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:4px;">
                            <label for="category" style="margin:0;">Category <span class="req">*</span></label>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <button type="button" id="quick-add-cat-btn" style="border:none;background:transparent;color:#0f766e;font-size:11px;font-weight:700;cursor:pointer;padding:0;">+ Add Category</button>
                                <a href="{{ route('expense-categories.index') }}" target="_blank" style="font-size:11px;font-weight:600;">Manage</a>
                            </div>
                        </div>
                        <select id="category" name="category" required>
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" @selected(old('category', $expense->category) === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        <script>
                            document.getElementById('quick-add-cat-btn')?.addEventListener('click', async function () {
                                const name = prompt('Nayi Expense Category ka naam likhein:');
                                if (!name || !name.trim()) return;
                                try {
                                    const res = await fetch('{{ route('expense-categories.store') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                                            'X-Requested-With': 'XMLHttpRequest',
                                        },
                                        body: JSON.stringify({ name: name.trim() }),
                                    });
                                    const data = await res.json();
                                    if (!res.ok) {
                                        alert(data.message || (data.errors && data.errors.name ? data.errors.name[0] : 'Category add nahi ho saki.'));
                                        return;
                                    }
                                    const sel = document.getElementById('category');
                                    const opt = document.createElement('option');
                                    opt.value = data.category.name;
                                    opt.textContent = data.category.name;
                                    opt.selected = true;
                                    sel.appendChild(opt);
                                } catch (e) {
                                    alert('Category add karte waqt error aa gaya.');
                                }
                            });
                        </script>
                    </div>
                    <div class="field">
                        <label for="amount">Amount (PKR) <span class="req">*</span></label>
                        <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount', $expense->amount) }}">
                    </div>
                    <div class="field">
                        <label for="expense_date">Expense Date <span class="req">*</span></label>
                        <input type="date" id="expense_date" name="expense_date" required value="{{ old('expense_date', $expense->expense_date ? \Illuminate\Support\Carbon::parse($expense->expense_date)->toDateString() : now()->toDateString()) }}">
                    </div>
                    <div class="field col-2">
                        <label for="description">Description</label>
                        <input type="text" id="description" name="description" value="{{ old('description', $expense->description) }}" placeholder="e.g. Diesel for TKA-1234, Port Qasim THC...">
                    </div>
                    <div class="field">
                        <label for="payment_method">Payment Method <span class="req">*</span></label>
                        <select id="payment_method" name="payment_method" required>
                            <optgroup label="Standard Methods">
                                @foreach($methods as $m)
                                    <option value="{{ $m }}" @selected(old('payment_method', $expense->payment_method ?? 'Cash') === $m)>{{ $m }}</option>
                                @endforeach
                            </optgroup>
                            @php $bankAccounts = \App\Models\Account::orderBy('title')->get(); @endphp
                            @if($bankAccounts->isNotEmpty())
                                <optgroup label="Banks &amp; Accounts">
                                    @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->title }}" @selected(old('payment_method', $expense->payment_method) === $acc->title)>{{ $acc->title }} ({{ ucfirst($acc->type ?? 'bank') }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                    <div class="field">
                        <label for="job_order_id">Job Order (optional)</label>
                        <select id="job_order_id" name="job_order_id">
                            <option value="">-- General Expense --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}" @selected(old('job_order_id', $expense->job_order_id) == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="vehicle_id">Vehicle (optional)</label>
                        <select id="vehicle_id" name="vehicle_id">
                            <option value="">-- No Vehicle --</option>
                            @foreach($vehicles as $v)
                                <option value="{{ $v->id }}" @selected(old('vehicle_id', $expense->vehicle_id) == $v->id)>{{ $v->vehicle_no }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="notes">Notes</label>
                        <input type="text" id="notes" name="notes" value="{{ old('notes', $expense->notes) }}">
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('expenses.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $expense->exists ? 'Update Expense' : 'Save Expense' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
