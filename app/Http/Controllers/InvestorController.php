<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\InvestorTransaction;
use App\Models\Voucher;
use Illuminate\Http\Request;
class InvestorController extends Controller
{
    public function index(Request $request)
    {
        $investors = $this->filteredQuery($request)->orderBy('name')->paginate(10)->withQueryString();
        $totals = $this->overallTotals();

        return view('investors.index', compact('investors', 'totals'));
    }

    public function print(Request $request)
    {
        $investors = $this->filteredQuery($request)->orderBy('name')->get();

        return view('investors.print', ['investors' => $investors, 'totals' => $this->overallTotals()]);
    }

    public function printStatement(Investor $investor)
    {
        [$entries, $totals] = $this->ledger($investor);

        return view('investors.print_statement', compact('investor', 'totals', 'entries'));
    }

    private function filteredQuery(Request $request)
    {
        $query = Investor::query()
            ->withSum(['transactions as invested' => fn ($q) => $q->where('type', 'investment')], 'amount')
            ->withSum(['transactions as profit_paid' => fn ($q) => $q->where('type', 'profit')], 'amount')
            ->withSum(['transactions as withdrawn' => fn ($q) => $q->where('type', 'withdrawal')], 'amount');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
            });
        }

        return $query;
    }

    private function overallTotals(): array
    {
        return [
            'invested' => (float) InvestorTransaction::where('type', 'investment')->sum('amount'),
            'profit' => (float) InvestorTransaction::where('type', 'profit')->sum('amount'),
            'withdrawn' => (float) InvestorTransaction::where('type', 'withdrawal')->sum('amount'),
        ];
    }

    public function create()
    {
        return view('investors.form', ['investor' => new Investor()]);
    }

    public function store(Request $request)
    {
        $investor = Investor::create($this->validated($request));
        log_activity('investor', "Investor {$investor->name} added");

        return redirect()->route('investors.show', $investor)->with('success', 'Investor add ho gaya.');
    }

    public function show(Investor $investor)
    {
        [$entries, $totals] = $this->ledger($investor);

        return view('investors.show', compact('investor', 'totals', 'entries'));
    }

    private function ledger(Investor $investor): array
    {
        $investor->load([
            'transactions' => fn ($q) => $q->orderBy('txn_date')->orderBy('id'),
            'vouchers' => fn ($q) => $q->with('account')->orderBy('voucher_date')->orderBy('id'),
        ]);

        $totals = [
            'invested' => $investor->totalByType('investment'),
            'profit' => $investor->totalByType('profit'),
            'withdrawn' => $investor->totalByType('withdrawal'),
        ];

        $entries = collect();

        foreach ($investor->transactions as $txn) {
            $entries->push([
                'date' => $txn->txn_date,
                'particulars' => status_label($txn->type) . ($txn->notes ? ' – ' . $txn->notes : ''),
                'doc' => 'TXN-' . $txn->id,
                'investment' => $txn->type === 'investment' ? (float) $txn->amount : 0.0,
                'returned' => $txn->type === 'withdrawal' ? (float) $txn->amount : 0.0,
                'profit' => $txn->type === 'profit' ? (float) $txn->amount : 0.0,
                'url' => null,
            ]);
        }

        foreach ($investor->vouchers as $voucher) {
            $entries->push([
                'date' => $voucher->voucher_date,
                'particulars' => Voucher::typeLabel($voucher->type)
                    . ($voucher->account ? ' – ' . $voucher->account->title : '')
                    . ($voucher->description ? ' – ' . $voucher->description : ''),
                'doc' => $voucher->voucher_no,
                'investment' => in_array($voucher->type, ['receipt', 'journal'], true) ? (float) $voucher->amount : 0.0,
                'returned' => $voucher->type === 'payment' ? (float) $voucher->amount : 0.0,
                'profit' => 0.0,
                'url' => route('vouchers.print', $voucher),
            ]);
        }

        $entries = $entries->sortBy(fn ($e) => \Illuminate\Support\Carbon::parse($e['date'])->toDateString())->values();

        $balance = 0.0;
        $ledgerIn = 0.0;
        $ledgerOut = 0.0;
        $ledgerProfit = 0.0;
        $entries = $entries->map(function ($entry) use (&$balance, &$ledgerIn, &$ledgerOut, &$ledgerProfit) {
            $ledgerIn += $entry['investment'];
            $ledgerOut += $entry['returned'];
            $ledgerProfit += $entry['profit'];
            $balance += $entry['investment'] - $entry['returned'];
            $entry['balance'] = $balance;

            return $entry;
        });

        $totals['ledger_in'] = $ledgerIn;
        $totals['returned'] = $ledgerOut;
        $totals['profit_paid'] = $ledgerProfit;
        $totals['balance'] = $balance;

        return [$entries, $totals];
    }

    public function edit(Investor $investor)
    {
        return view('investors.form', compact('investor'));
    }

    public function update(Request $request, Investor $investor)
    {
        $investor->update($this->validated($request));
        log_activity('investor', "Investor {$investor->name} updated");

        return redirect()->route('investors.show', $investor)->with('success', 'Investor update ho gaya.');
    }

    public function destroy(Investor $investor)
    {
        $name = $investor->name;
        $investor->delete();
        log_activity('investor', "Investor {$name} deleted");

        return redirect()->route('investors.index')->with('success', "Investor {$name} delete ho gaya.");
    }

    public function storeTransaction(Request $request, Investor $investor)
    {
        $data = $request->validate([
            'type' => ['required', 'in:investment,profit,withdrawal'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'txn_date' => ['required', 'date'],
            'method' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['investor_id'] = $investor->id;
        $data['created_by'] = auth()->id();
        InvestorTransaction::create($data);
        log_activity('investor', status_label($data['type']) . ' ' . pkr($data['amount']) . " recorded for {$investor->name}");

        return back()->with('success', 'Transaction record ho gayi.');
    }

    public function destroyTransaction(InvestorTransaction $transaction)
    {
        $investorId = $transaction->investor_id;
        $transaction->delete();
        log_activity('investor', 'Investor transaction entry deleted');

        return redirect()->route('investors.show', $investorId)->with('success', 'Transaction delete ho gayi.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
