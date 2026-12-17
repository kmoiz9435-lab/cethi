<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\InvestorTransaction;
use Illuminate\Http\Request;

class InvestorController extends Controller
{
    public function index(Request $request)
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

        $investors = $query->orderBy('name')->paginate(10)->withQueryString();
        $totals = [
            'invested' => (float) InvestorTransaction::where('type', 'investment')->sum('amount'),
            'profit' => (float) InvestorTransaction::where('type', 'profit')->sum('amount'),
            'withdrawn' => (float) InvestorTransaction::where('type', 'withdrawal')->sum('amount'),
        ];

        return view('investors.index', compact('investors', 'totals'));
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
        $investor->load(['transactions' => fn ($q) => $q->orderByDesc('txn_date')->orderByDesc('id')]);
        $totals = [
            'invested' => $investor->totalByType('investment'),
            'profit' => $investor->totalByType('profit'),
            'withdrawn' => $investor->totalByType('withdrawal'),
        ];

        return view('investors.show', compact('investor', 'totals'));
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
