@extends('layouts.app')

@section('title', $expense->exists ? 'Edit Expense' : 'New Expense')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $expense->exists ? 'Edit Expense ' . $expense->expense_no : 'New Expense (Multi-Row Sheet)' }}</h2>
            <p>Staff balance ke andar reh kar ek ya multiple expenses add karein. Enter dabane se nayi row khulegi.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('expenses.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    @if(! $expense->exists)
        {{-- Top Balance Summary --}}
        <div class="stat-row" id="sheet-stats" style="margin-bottom:14px;">
            <div class="stat">
                <div class="label">Staff Available Balance</div>
                <div class="value v-blue" id="stat-available">PKR 0</div>
            </div>
            <div class="stat">
                <div class="label">This Sheet Total</div>
                <div class="value v-red" id="stat-total">PKR 0</div>
            </div>
            <div class="stat">
                <div class="label">Remaining After Save</div>
                <div class="value v-green" id="stat-remaining">PKR 0</div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('expenses.store') }}" id="expense-sheet-form">
                    @csrf

                    <div class="form-grid cols-4" style="margin-bottom:16px;">
                        <div class="field">
                            <label for="staff_id">Staff Member</label>
                            <select id="staff_id" name="staff_id">
                                <option value="">-- Office / Direct --</option>
                                @foreach($staffMembers ?? [] as $st)
                                    <option value="{{ $st->id }}" data-balance="{{ $st->available_balance }}" @selected(old('staff_id', \App\Models\Staff::where('user_id', auth()->id())->value('id')) == $st->id)>
                                        {{ $st->name }} (PKR {{ number_format($st->available_balance, 0) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="job_order_id">Job Order (Optional)</label>
                            <select id="job_order_id" name="job_order_id">
                                <option value="">-- General / No Job --</option>
                                @foreach($orders as $o)
                                    <option value="{{ $o->id }}" @selected(old('job_order_id', $expense->job_order_id) == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="expense_date">Date <span class="req">*</span></label>
                            <input type="date" id="expense_date" name="expense_date" required value="{{ old('expense_date', now()->toDateString()) }}">
                        </div>

                        <div class="field">
                            <label for="port_invoice">Port Invoice # (Optional)</label>
                            <input type="text" id="port_invoice" name="port_invoice" value="{{ old('port_invoice') }}" placeholder="e.g. PI-12345">
                        </div>
                    </div>

                    <datalist id="expense-categories-list">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">
                        @endforeach
                    </datalist>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:8px;">
                        <strong style="font-size:13px;color:#334155;">Expense Rows (Enter = New Row)</strong>
                        <div style="display:flex;gap:8px;">
                            <button type="button" id="quick-add-cat-btn" class="btn btn-outline btn-sm">+ New Category</button>
                            <button type="button" id="add-row-btn" class="btn btn-dark btn-sm">+ Add Row</button>
                        </div>
                    </div>

                    @error('items') <div class="error-text" style="margin-bottom:8px;">{{ $message }}</div> @enderror
                    @error('amount') <div class="error-text" style="margin-bottom:8px;">{{ $message }}</div> @enderror

                    <div class="table-wrap">
                        <table class="tbl" style="border:1px solid #e2e8f0;" id="expense-rows-table">
                            <thead>
                            <tr>
                                <th style="width:42px;">#</th>
                                <th style="width:260px;">Category (Search / Select) *</th>
                                <th>Description</th>
                                <th style="width:170px;" class="text-end">Amount (PKR) *</th>
                                <th style="width:48px;"></th>
                            </tr>
                            </thead>
                            <tbody id="expense-rows-body">
                            <tr class="exp-row">
                                <td class="muted row-num">1</td>
                                <td>
                                    <input type="text" name="items[0][category]" list="expense-categories-list" class="exp-cat" placeholder="Type to search category..." autocomplete="off" required style="width:100%;padding:7px 9px;">
                                </td>
                                <td>
                                    <input type="text" name="items[0][description]" class="exp-desc" placeholder="e.g. Gate pass, A/O, labour..." style="width:100%;padding:7px 9px;">
                                </td>
                                <td>
                                    <input type="number" name="items[0][amount]" class="exp-amt text-end" min="0.01" step="0.01" placeholder="0" required style="width:100%;padding:7px 9px;">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-danger btn-sm row-del" title="Remove">&times;</button>
                                </td>
                            </tr>
                            </tbody>
                            <tfoot>
                            <tr>
                                <td colspan="3" class="text-end strong">Total Amount</td>
                                <td class="text-end num strong" id="sheet-foot-total">PKR 0</td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="form-actions" style="margin-top:16px;">
                        <a href="{{ route('expenses.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="save-sheet-btn">Save Expenses</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            (function () {
                const tbody = document.getElementById('expense-rows-body');
                const addBtn = document.getElementById('add-row-btn');
                const staffSel = document.getElementById('staff_id');
                const statAvail = document.getElementById('stat-available');
                const statTotal = document.getElementById('stat-total');
                const statRem = document.getElementById('stat-remaining');
                const footTotal = document.getElementById('sheet-foot-total');
                const saveBtn = document.getElementById('save-sheet-btn');
                let rowIdx = 1;

                const fmt = (v) => 'PKR ' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

                function renumber() {
                    tbody.querySelectorAll('.exp-row').forEach((tr, i) => {
                        tr.querySelector('.row-num').textContent = i + 1;
                    });
                }

                function calcTotals() {
                    let sum = 0;
                    tbody.querySelectorAll('.exp-amt').forEach(inp => {
                        sum += parseFloat(inp.value || 0) || 0;
                    });
                    footTotal.textContent = fmt(sum);
                    statTotal.textContent = fmt(sum);

                    const opt = staffSel.options[staffSel.selectedIndex];
                    if (opt && opt.value) {
                        const bal = parseFloat(opt.dataset.balance || 0) || 0;
                        const rem = bal - sum;
                        statAvail.textContent = fmt(bal);
                        statRem.textContent = fmt(rem);
                        statRem.className = 'value ' + (rem < 0 ? 'v-red' : 'v-green');
                        saveBtn.disabled = rem < -0.009;
                    } else {
                        statAvail.textContent = 'Office';
                        statRem.textContent = '-';
                        statRem.className = 'value muted';
                        saveBtn.disabled = false;
                    }
                }

                function addRow(focus = true) {
                    const tr = document.createElement('tr');
                    tr.className = 'exp-row';
                    tr.innerHTML = `
                        <td class="muted row-num">${tbody.children.length + 1}</td>
                        <td><input type="text" name="items[${rowIdx}][category]" list="expense-categories-list" class="exp-cat" placeholder="Type to search category..." autocomplete="off" style="width:100%;padding:7px 9px;"></td>
                        <td><input type="text" name="items[${rowIdx}][description]" class="exp-desc" placeholder="e.g. Gate pass, A/O, labour..." style="width:100%;padding:7px 9px;"></td>
                        <td><input type="number" name="items[${rowIdx}][amount]" class="exp-amt text-end" min="0.01" step="0.01" placeholder="0" style="width:100%;padding:7px 9px;"></td>
                        <td class="text-center"><button type="button" class="btn btn-danger btn-sm row-del" title="Remove">&times;</button></td>
                    `;
                    tbody.appendChild(tr);
                    rowIdx++;
                    renumber();
                    if (focus) tr.querySelector('.exp-cat')?.focus();
                }

                addBtn.addEventListener('click', () => addRow(true));
                staffSel.addEventListener('change', calcTotals);
                tbody.addEventListener('input', (e) => {
                    if (e.target.classList.contains('exp-amt')) calcTotals();
                });
                tbody.addEventListener('click', (e) => {
                    if (e.target.classList.contains('row-del')) {
                        if (tbody.querySelectorAll('.exp-row').length > 1) {
                            e.target.closest('.exp-row').remove();
                            renumber();
                            calcTotals();
                        }
                    }
                });
                tbody.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' && e.target.matches('input')) {
                        e.preventDefault();
                        const row = e.target.closest('.exp-row');
                        if (e.target.classList.contains('exp-cat')) {
                            row.querySelector('.exp-desc')?.focus();
                        } else if (e.target.classList.contains('exp-desc')) {
                            row.querySelector('.exp-amt')?.focus();
                        } else if (e.target.classList.contains('exp-amt')) {
                            addRow(true);
                        }
                    }
                });

                // Quick add category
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
                            alert(data.message || 'Category add nahi ho saki.');
                            return;
                        }
                        const dl = document.getElementById('expense-categories-list');
                        const opt = document.createElement('option');
                        opt.value = data.category.name;
                        dl.appendChild(opt);
                        alert('Category "' + data.category.name + '" add ho gayi!');
                    } catch (e) {
                        alert('Category add karte waqt error aa gaya.');
                    }
                });

                calcTotals();
            })();
        </script>
    @else
        {{-- Edit single expense --}}
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('expenses.update', $expense) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="payment_method" value="{{ old('payment_method', $expense->payment_method ?: 'Staff Cash') }}">
                    <div class="form-grid cols-3">
                        <div class="field">
                            <label for="category">Category <span class="req">*</span></label>
                            <input type="text" id="category" name="category" list="edit-cats" required value="{{ old('category', $expense->category) }}">
                            <datalist id="edit-cats">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="field">
                            <label for="amount">Amount (PKR) <span class="req">*</span></label>
                            <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="{{ old('amount', $expense->amount) }}">
                            @error('amount') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="expense_date">Expense Date <span class="req">*</span></label>
                            <input type="date" id="expense_date" name="expense_date" required value="{{ old('expense_date', $expense->expense_date ? \Illuminate\Support\Carbon::parse($expense->expense_date)->toDateString() : now()->toDateString()) }}">
                        </div>
                        <div class="field">
                            <label for="staff_id">Staff Member</label>
                            <select id="staff_id" name="staff_id">
                                <option value="">-- Office / Direct --</option>
                                @foreach($staffMembers ?? [] as $st)
                                    <option value="{{ $st->id }}" @selected(old('staff_id', $expense->staff_id) == $st->id)>
                                        {{ $st->name }} (PKR {{ number_format($st->available_balance, 0) }})
                                    </option>
                                @endforeach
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
                            <label for="description">Description</label>
                            <input type="text" id="description" name="description" value="{{ old('description', $expense->description) }}">
                        </div>
                    </div>
                    <div class="form-actions">
                        <a href="{{ route('expenses.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Expense</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @php $recentExpenses = \App\Models\Expense::with('jobOrder')->orderByDesc('expense_date')->orderByDesc('id')->limit(10)->get(); @endphp
    <div class="card" style="margin-top:16px;">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'expenses']) Recent Expenses</div>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>Expense #</th>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Job Order</th>
                        <th>Description</th>
                        <th>Payment Method</th>
                        <th class="text-end">Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentExpenses as $re)
                        <tr>
                            <td class="strong">{{ $re->expense_no }}</td>
                            <td class="nowrap">{{ fmt_date($re->expense_date) }}</td>
                            <td><span class="badge badge-planned">{{ $re->category }}</span></td>
                            <td>{{ $re->jobOrder->order_no ?? '-' }}</td>
                            <td>{{ $re->description ?: '-' }}</td>
                            <td>{{ $re->payment_method }}</td>
                            <td class="text-end num strong">{{ pkr($re->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-row">Abhi koi expense darj nahi hua.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
