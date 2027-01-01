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
            'vouchers' => fn ($q) => $q->with(['account', 'jobOrder'])->orderBy('voucher_date')->orderBy('id'),
            'deposits' => fn ($q) => $q->with(['shippingLine', 'jobOrder'])->orderBy('deposit_date')->orderBy('id'),
        ]);

        $totals = [
            'invested' => (float) $investor->deposits->sum('deposit_amount') + $investor->totalByType('investment'),
            'profit' => $investor->totalByType('profit'),
            'withdrawn' => $investor->totalByType('withdrawal'),
        ];

        $commissionTotal = (float) $investor->deposits->sum(function ($d) {
            $amt = (float) ($d->investor_commission_amount ?? 0);
            return $amt > 0 ? $amt : (float) ($d->investor_profit ?? 0);
        });
        $totals['commission_total'] = $commissionTotal;
        $totals['commission_payable'] = max(0.0, $commissionTotal - (float) $totals['profit']);

        $entries = collect();
        $invOb = (float) ($investor->opening_balance ?? 0);
        if ($invOb != 0.0) {
            $entries->push([
                'date' => '0000-00-00',
                'job_no' => 'OB',
                'particulars' => 'Opening Balance',
                'investment' => abs($invOb),
                'cr_dr' => $invOb > 0 ? 'CR' : 'DR',
                'commission' => 0.0,
                'url' => route('investors.edit', $investor),
            ]);
        }

        foreach ($investor->deposits as $dep) {
            $comm = (float) ($dep->investor_commission_amount ?? 0);
            if ($comm <= 0) {
                $comm = (float) ($dep->investor_profit ?? 0);
            }
            $entries->push([
                'date' => $dep->deposit_date,
                'job_no' => $dep->jobOrder?->order_no ?: $dep->deposit_no,
                'particulars' => ($dep->shippingLine?->name ?: 'Security Deposit') . ' (' . $dep->deposit_no . ')',
                'investment' => (float) $dep->deposit_amount,
                'cr_dr' => 'CR',
                'commission' => $comm,
                'url' => route('deposits.show', $dep),
            ]);
        }

        foreach ($investor->vouchers as $voucher) {
            $isPayment = $voucher->type === 'payment';
            $entries->push([
                'date' => $voucher->voucher_date,
                'job_no' => $voucher->jobOrder?->order_no ?: $voucher->voucher_no,
                'particulars' => Voucher::typeLabel($voucher->type)
                    . ($voucher->account ? ' – ' . $voucher->account->title : '')
                    . ($voucher->description ? ' – ' . $voucher->description : ''),
                'investment' => (float) $voucher->amount,
                'cr_dr' => $isPayment ? 'DR' : 'CR',
                'commission' => 0.0,
                'url' => route('vouchers.print', $voucher),
            ]);
        }

        foreach ($investor->transactions as $txn) {
            if ($txn->type === 'investment' && str_contains((string) $txn->notes, 'Security Deposit')) {
                continue;
            }
            $isCr = $txn->type === 'investment';
            $entries->push([
                'date' => $txn->txn_date,
                'job_no' => 'TXN-' . $txn->id,
                'particulars' => status_label($txn->type) . ($txn->notes ? ' – ' . $txn->notes : ''),
                'investment' => $txn->type === 'profit' ? 0.0 : (float) $txn->amount,
                'cr_dr' => $isCr ? 'CR' : 'DR',
                'commission' => $txn->type === 'profit' ? -(float) $txn->amount : 0.0,
                'url' => null,
            ]);
        }

        $entries = $entries->sortBy(fn ($e) => \Illuminate\Support\Carbon::parse($e['date'])->toDateString())->values();

        $balance = 0.0;
        $ledgerCr = 0.0;
        $ledgerDr = 0.0;
        $ledgerComm = 0.0;
        foreach ($entries as $entry) {
            if ($entry['cr_dr'] === 'CR') {
                $ledgerCr += $entry['investment'];
                $balance += $entry['investment'];
            } else {
                $ledgerDr += $entry['investment'];
                $balance -= $entry['investment'];
            }
            $ledgerComm += $entry['commission'];
        }

        $totals['ledger_cr'] = $ledgerCr;
        $totals['ledger_dr'] = $ledgerDr;
        $totals['commission_net'] = $ledgerComm;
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['opening_balance'] = $data['opening_balance'] ?? 0;

        return $data;
    }
}
