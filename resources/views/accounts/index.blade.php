@extends('layouts.app')

@section('title', 'Chart of Accounts')

@section('content')
    <div class="page-head">
        <div>
            <h2>Chart of Accounts</h2>
            <p>Manage Cash &amp; Bank accounts</p>
        </div>
        <div class="head-actions">
            @if(auth()->user()->canEdit())
                <button type="button" class="btn btn-primary" id="addAccountBtn">@include('partials.icon', ['name' => 'plus']) Add New Account</button>
                <button type="button" class="btn btn-outline" id="addCategoryBtn">@include('partials.icon', ['name' => 'plus']) Add Category</button>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <form class="filter-bar" style="margin:0; flex:1" method="GET" action="{{ route('accounts.index') }}">
                <div class="field">
                    <label>Show</label>
                    <select name="per_page" onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" @selected((int) request('per_page', 10) === $n)>{{ $n }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field grow">
                    <label>Search accounts</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Code, title, head/group...">
                </div>
                <button class="btn btn-dark" type="submit">Search</button>
                @if(request()->hasAny(['q', 'per_page']))
                    <a href="{{ route('accounts.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Code</th>
                        <th>Head / Group</th>
                        <th>Account Title</th>
                        <th>Type</th>
                        <th>Opening / Current</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($accounts as $account)
                        <tr>
                            <td class="muted">{{ $accounts->firstItem() + $loop->index }}</td>
                            <td class="strong nowrap">{{ $account->code }}</td>
                            <td>{{ $account->category->name ?? '-' }}</td>
                            <td class="strong">{{ $account->title }}</td>
                            <td>
                                <span class="badge {{ $account->type === 'debit' ? 'badge-pending' : 'badge-in_progress' }}">{{ $account->typeLabel() }}</span>
                            </td>
                            <td class="nowrap">
                                @php $cur = (float) ($account->current_balance ?? $account->opening_balance); @endphp
                                <div class="strong" style="color:{{ $cur < 0 ? 'var(--red)' : 'var(--green)' }}">{{ number_format(abs($cur), 2) }} {{ $cur < 0 ? 'Cr' : 'Dr' }}</div>
                                <div class="muted small">Opening: {{ number_format((float) $account->opening_balance, 2) }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $account->is_active ? 'badge-completed' : 'badge-cancelled' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-outline btn-sm" href="{{ route('accounts.ledger', $account) }}">Ledger</a>
                                    @if(auth()->user()->canEdit())
                                        <button type="button" class="btn btn-outline btn-sm js-edit-account"
                                                data-action="{{ route('accounts.update', $account) }}"
                                                data-title="{{ $account->title }}"
                                                data-category="{{ $account->account_category_id }}"
                                                data-type="{{ $account->type }}"
                                                data-opening="{{ $account->opening_balance }}"
                                                data-active="{{ $account->is_active ? 1 : 0 }}">Edit</button>
                                    @endif
                                    <a class="btn btn-outline btn-sm nowrap" href="{{ route('accounts.history', $account) }}">History ({{ $account->histories_count }})</a>
                                    @if(auth()->user()->canEdit())
                                        <form class="inline" method="POST" action="{{ route('accounts.toggle', $account) }}">
                                            @csrf
                                            <button class="btn {{ $account->is_active ? 'btn-outline' : 'btn-primary' }} btn-icon btn-sm" type="submit" title="{{ $account->is_active ? 'Deactivate' : 'Activate' }}">
                                                @include('partials.icon', ['name' => $account->is_active ? 'eye' : 'check'])
                                            </button>
                                        </form>
                                        <form class="inline" method="POST" action="{{ route('accounts.destroy', $account) }}" data-confirm="Account {{ $account->code }} – {{ $account->title }} delete karna hai?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete">@include('partials.icon', ['name' => 'trash'])</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Koi account nahi mila. "Add New Account" se pehla account banayein.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $accounts->links() }}
        </div>
    </div>

    <div id="accountModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:2000; align-items:center; justify-content:center; padding:16px;">
        <div style="background:#fff; border-radius:12px; width:100%; max-width:520px; max-height:92vh; overflow:auto; box-shadow:0 24px 60px rgba(15,23,42,.3);">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #e2e8f0;">
                <h3 id="accountModalTitle" style="margin:0; font-size:1.05rem;">Add New Account</h3>
                <button type="button" class="js-close-account" style="border:none; background:none; font-size:1.4rem; line-height:1; cursor:pointer; color:#64748b;">&times;</button>
            </div>
            <form id="accountForm" method="POST" action="{{ route('accounts.store') }}">
                @csrf
                <input type="hidden" name="_method" value="PUT" id="accountMethod" disabled>
                <div style="padding:20px;">
                    <p class="muted small" style="margin-top:0;">Create a new financial account.</p>
                    <div class="field">
                        <label for="accCategory">Select Head (Category)</label>
                        <select id="accCategory" name="account_category_id">
                            <option value="">Select Head</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="accTitle">Account Title <span class="req">*</span></label>
                        <input type="text" id="accTitle" name="title" required placeholder="e.g. UBL Current">
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="field">
                            <label for="accType">Type</label>
                            <select id="accType" name="type">
                                <option value="debit">Debit</option>
                                <option value="credit">Credit</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="accOpening">Opening Balance</label>
                            <input type="number" id="accOpening" name="opening_balance" step="0.01" value="0">
                        </div>
                    </div>
                    <label style="display:flex; gap:8px; align-items:center; font-size:0.875rem; cursor:pointer;">
                        <input type="checkbox" id="accActive" name="is_active" value="1" checked> Active Account
                    </label>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px; padding:14px 20px; border-top:1px solid #e2e8f0;">
                    <button type="button" class="btn btn-dark js-close-account">Close</button>
                    <button type="submit" class="btn btn-primary">Save Account</button>
                </div>
            </form>
        </div>
    </div>

    <div id="categoryModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:2000; align-items:center; justify-content:center; padding:16px;">
        <div style="background:#fff; border-radius:12px; width:100%; max-width:460px; box-shadow:0 24px 60px rgba(15,23,42,.3);">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #e2e8f0;">
                <h3 style="margin:0; font-size:1.05rem;">Add New Category</h3>
                <button type="button" class="js-close-category" style="border:none; background:none; font-size:1.4rem; line-height:1; cursor:pointer; color:#64748b;">&times;</button>
            </div>
            <form method="POST" action="{{ route('account-categories.store') }}">
                @csrf
                <div style="padding:20px;">
                    <p class="muted small" style="margin-top:0;">Create a new account category/head.</p>
                    <div class="field">
                        <label for="categoryName">Head Name <span class="req">*</span></label>
                        <input type="text" id="categoryName" name="name" required placeholder="e.g. Current Assets">
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px; padding:14px 20px; border-top:1px solid #e2e8f0;">
                    <button type="button" class="btn btn-dark js-close-category">Close</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const accountModal = document.getElementById('accountModal');
            const categoryModal = document.getElementById('categoryModal');
            const accountForm = document.getElementById('accountForm');
            const methodInput = document.getElementById('accountMethod');
            const modalTitle = document.getElementById('accountModalTitle');
            const category = document.getElementById('accCategory');
            const title = document.getElementById('accTitle');
            const type = document.getElementById('accType');
            const opening = document.getElementById('accOpening');
            const active = document.getElementById('accActive');

            function open(el) { el.style.display = 'flex'; }
            function close(el) { el.style.display = 'none'; }

            document.getElementById('addAccountBtn')?.addEventListener('click', function () {
                accountForm.reset();
                accountForm.action = '{{ route('accounts.store') }}';
                methodInput.disabled = true;
                modalTitle.textContent = 'Add New Account';
                active.checked = true;
                open(accountModal);
            });

            document.querySelectorAll('.js-edit-account').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    accountForm.action = btn.dataset.action;
                    methodInput.disabled = false;
                    modalTitle.textContent = 'Edit Account';
                    category.value = btn.dataset.category || '';
                    title.value = btn.dataset.title || '';
                    type.value = btn.dataset.type || 'debit';
                    opening.value = btn.dataset.opening || 0;
                    active.checked = btn.dataset.active === '1';
                    open(accountModal);
                });
            });

            document.querySelectorAll('.js-close-account').forEach(el => el.addEventListener('click', () => close(accountModal)));
            document.querySelectorAll('.js-close-category').forEach(el => el.addEventListener('click', () => close(categoryModal)));
            document.getElementById('addCategoryBtn')?.addEventListener('click', () => open(categoryModal));
            [accountModal, categoryModal].forEach(function (modal) {
                modal.addEventListener('click', function (e) { if (e.target === modal) close(modal); });
            });
        })();
    </script>
@endpush
