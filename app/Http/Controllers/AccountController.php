<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountCategory;
use App\Models\AccountHistory;
use App\Models\Expense;
use App\Models\Voucher;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $query = Account::with('category')->withCount('histories');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            });
        }

        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $accounts = $query->orderBy('code')->paginate($perPage)->withQueryString();
        $this->attachCurrentBalances($accounts->getCollection());

        return view('accounts.index', [
            'accounts' => $accounts,
            'categories' => AccountCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['code'] = 'ACC-' . str_pad((string) (((int) Account::max('id')) + 1), 4, '0', STR_PAD_LEFT);
        $data['is_active'] = $request->boolean('is_active');
        $account = Account::create($data);
        $this->logHistory($account, 'Created', 'Account created with opening balance ' . pkr($account->opening_balance));

        return redirect()->route('accounts.index')->with('success', "Account {$account->code} – {$account->title} ban gaya.");
    }

    public function update(Request $request, Account $account)
    {
        $data = $this->validated($request);
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        $changes = [];
        foreach (['title' => 'Title', 'type' => 'Type', 'opening_balance' => 'Opening Balance', 'account_category_id' => 'Head / Group'] as $field => $label) {
            $old = (string) ($account->{$field} ?? '');
            $new = (string) ($data[$field] ?? '');
            if ($old !== $new) {
                $changes[] = "{$label}: " . ($old !== '' ? $old : '-') . ' → ' . ($new !== '' ? $new : '-');
            }
        }
        if ((bool) $account->is_active !== (bool) $data['is_active']) {
            $changes[] = 'Status: ' . ($account->is_active ? 'Active' : 'Inactive') . ' → ' . ($data['is_active'] ? 'Active' : 'Inactive');
        }

        $account->update($data);
        if ($changes) {
            $this->logHistory($account, 'Updated', implode('; ', $changes));
        }

        return redirect()->route('accounts.index')->with('success', "Account {$account->code} update ho gaya.");
    }

    public function toggle(Account $account)
    {
        $account->update(['is_active' => ! $account->is_active]);
        $this->logHistory($account, 'Status', 'Status changed to ' . ($account->is_active ? 'Active' : 'Inactive'));

        return back()->with('success', "Account {$account->code} ab " . ($account->is_active ? 'Active' : 'Inactive') . ' hai.');
    }

    public function destroy(Account $account)
    {
        $label = "{$account->code} – {$account->title}";
        $account->delete();

        return redirect()->route('accounts.index')->with('success', "Account {$label} delete ho gaya.");
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:account_categories,name'],
        ]);
        $category = AccountCategory::create($data);

        return redirect()->route('accounts.index')->with('success', "Category \"{$category->name}\" add ho gayi.");
    }

    public function ledger(Request $request, Account $account)
    {
        $account->load('category');
        $key = mb_strtolower(trim($account->title));

        $entries = collect();

        $vouchers = Voucher::where(function ($w) use ($account, $key) {
            $w->where('account_id', $account->id)
                ->orWhereRaw('LOWER(TRIM(party)) = ?', [$key]);
        })->with('account')->orderBy('voucher_date')->orderBy('id')->get();
        foreach ($vouchers as $voucher) {
            $isPartyMatch = mb_strtolower(trim((string) $voucher->party)) === $key && (int) ($voucher->account_id ?? 0) !== (int) $account->id;
            if ($isPartyMatch) {
                $in = $voucher->type === 'payment' ? (float) $voucher->amount : 0.0;
                $out = $voucher->type === 'receipt' ? (float) $voucher->amount : 0.0;
            } else {
                $in = in_array($voucher->type, ['receipt', 'journal'], true) ? (float) $voucher->amount : 0.0;
                $out = $voucher->type === 'payment' ? (float) $voucher->amount : 0.0;
            }
            $entries->push([
                'date' => $voucher->voucher_date,
                'doc' => $voucher->voucher_no,
                'particulars' => Voucher::typeLabel($voucher->type) . ($voucher->account ? ' – ' . $voucher->account->title : '') . ($voucher->party ? ' → ' . $voucher->party : '') . ($voucher->description ? ' – ' . $voucher->description : ''),
                'in' => $in,
                'out' => $out,
                'url' => route('vouchers.print', $voucher),
            ]);
        }

        $expenses = Expense::whereRaw('LOWER(TRIM(category)) = ?', [$key])
            ->orderBy('expense_date')->orderBy('id')->get();
        foreach ($expenses as $expense) {
            $entries->push([
                'date' => $expense->expense_date,
                'doc' => $expense->expense_no,
                'particulars' => 'Expense – ' . $expense->category . ($expense->description ? ' – ' . $expense->description : ''),
                'in' => 0.0,
                'out' => (float) $expense->amount,
                'url' => route('expenses.print-one', $expense),
            ]);
        }

        $entries = $entries->sortBy('date')->values();
        $balance = (float) $account->opening_balance;
        $totalIn = 0.0;
        $totalOut = 0.0;
        $entries = $entries->map(function ($entry) use (&$balance, &$totalIn, &$totalOut) {
            $totalIn += $entry['in'];
            $totalOut += $entry['out'];
            $balance += $entry['in'] - $entry['out'];
            $entry['balance'] = $balance;

            return $entry;
        });

        return view('accounts.ledger', [
            'account' => $account,
            'entries' => $entries,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'closing' => $balance,
            'receiptTotal' => (float) $vouchers->where('type', 'receipt')->sum('amount'),
            'paymentTotal' => (float) $vouchers->where('type', 'payment')->sum('amount'),
            'journalTotal' => (float) $vouchers->where('type', 'journal')->sum('amount'),
        ]);
    }

    public function history(Account $account)
    {
        $account->load(['category', 'histories' => fn ($q) => $q->with('user')->orderByDesc('id')]);

        return view('accounts.history', ['account' => $account]);
    }

    private function attachCurrentBalances($accounts): void
    {
        $receipts = $this->sumBy(Voucher::where('type', 'receipt')->whereNull('account_id'), 'party');
        $payments = $this->sumBy(Voucher::where('type', 'payment')->whereNull('account_id'), 'party');
        $journals = $this->sumBy(Voucher::where('type', 'journal')->whereNull('account_id'), 'party');
        $partyReceiptsFromOtherAcc = $this->sumBy(Voucher::where('type', 'receipt')->whereNotNull('account_id'), 'party');
        $partyPaymentsFromOtherAcc = $this->sumBy(Voucher::where('type', 'payment')->whereNotNull('account_id'), 'party');
        $expenses = $this->sumBy(Expense::query(), 'category');
        $accReceipts = $this->sumByAccount('receipt');
        $accPayments = $this->sumByAccount('payment');
        $accJournals = $this->sumByAccount('journal');

        foreach ($accounts as $account) {
            $key = mb_strtolower(trim($account->title));
            $in = ($receipts[$key] ?? 0) + ($journals[$key] ?? 0)
                + ($accReceipts[$account->id] ?? 0) + ($accJournals[$account->id] ?? 0)
                + ($partyPaymentsFromOtherAcc[$key] ?? 0);
            $out = ($payments[$key] ?? 0) + ($expenses[$key] ?? 0)
                + ($accPayments[$account->id] ?? 0)
                + ($partyReceiptsFromOtherAcc[$key] ?? 0);
            $account->current_balance = $account->currentBalance((float) $in, (float) $out);
        }
    }

    private function sumByAccount(string $type): array
    {
        return Voucher::where('type', $type)->whereNotNull('account_id')
            ->selectRaw('account_id, SUM(amount) as total')
            ->groupBy('account_id')
            ->pluck('total', 'account_id')
            ->map(fn ($total) => (float) $total)
            ->all();
    }

    private function sumBy($query, string $column): array
    {
        return $query->selectRaw("{$column}, SUM(amount) as total")
            ->groupBy($column)
            ->pluck('total', $column)
            ->mapWithKeys(fn ($total, $key) => [mb_strtolower(trim((string) $key)) => (float) $total])
            ->all();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'account_category_id' => ['nullable', 'exists:account_categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:debit,credit'],
            'opening_balance' => ['nullable', 'numeric'],
        ]);
    }

    private function logHistory(Account $account, string $action, ?string $changes = null): void
    {
        AccountHistory::create([
            'account_id' => $account->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
