<?php

namespace App\Http\Controllers;

use App\Models\InsuranceCompany;
use App\Models\JobOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InsuranceCompanyController extends Controller
{
    public function index(Request $request)
    {
        $query = InsuranceCompany::query();

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('contact_person', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $companies = $query->orderBy('name')->paginate(10)->withQueryString();

        $allJobs = JobOrder::whereNotNull('insurance_company')
            ->where('insurance_company', '!=', '')
            ->get(['id', 'insurance_company', 'duty', 'assessable_value', 'insurance_commission_amount']);

        $companies->getCollection()->transform(function ($c) use ($allJobs) {
            $grp = $allJobs->filter(fn ($j) => strcasecmp(trim($j->insurance_company), trim($c->name)) === 0);
            $c->jobs_count = $grp->count();
            $c->total_duty = (float) $grp->sum('duty');
            $c->total_commission = (float) $grp->sum('insurance_commission_amount');
            return $c;
        });

        return view('insurance_companies.index', compact('companies'));
    }

    public function create()
    {
        return view('insurance_companies.form', ['company' => new InsuranceCompany()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['default_commission_pct'] = $data['default_commission_pct'] ?? 0;
        $company = InsuranceCompany::create($data);
        log_activity('insurance', "Insurance company {$company->name} added");

        return redirect()->route('insurance-companies.index')->with('success', "Insurance company {$company->name} add ho gayi.");
    }

    public function show(InsuranceCompany $insuranceCompany)
    {
        $normName = strtolower(trim($insuranceCompany->name));

        $orders = JobOrder::with('customer')
            ->whereRaw('LOWER(TRIM(insurance_company)) = ?', [$normName])
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        $vouchers = \App\Models\Voucher::with(['account', 'jobOrder'])
            ->whereRaw('LOWER(TRIM(party)) = ?', [$normName])
            ->orderBy('voucher_date')
            ->orderBy('id')
            ->get();

        $entries = collect();
        $insOb = (float) ($insuranceCompany->opening_balance ?? 0);
        if ($insOb != 0.0) {
            $entries->push([
                'date' => '0000-00-00',
                'sort_id' => 0,
                'doc' => 'OB',
                'particulars' => 'Opening Balance',
                'credit' => $insOb > 0 ? $insOb : 0.0,
                'debit' => $insOb < 0 ? abs($insOb) : 0.0,
                'url' => route('insurance-companies.edit', $insuranceCompany),
            ]);
        }
        foreach ($orders as $o) {
            $comm = (float) ($o->insurance_commission_amount ?? 0);
            if ($comm <= 0 && (float) ($o->duty ?? 0) <= 0) {
                continue;
            }
            $entries->push([
                'date' => $o->order_date,
                'sort_id' => $o->id,
                'doc' => $o->order_no,
                'particulars' => 'Job Order ' . $o->order_no . ' (' . ($o->customer->name ?? '-') . ') — Duty: ' . pkr($o->duty ?? 0) . ' @ ' . number_format((float) ($o->insurance_commission_percent ?? 0), 2) . '%',
                'credit' => $comm,
                'debit' => 0.0,
                'url' => route('job-orders.show', $o),
            ]);
        }

        foreach ($vouchers as $v) {
            $entries->push([
                'date' => $v->voucher_date,
                'sort_id' => $v->id,
                'doc' => $v->voucher_no,
                'particulars' => \App\Models\Voucher::typeLabel($v->type) . ($v->account ? ' (' . $v->account->title . ')' : '') . ($v->description ? ' — ' . $v->description : ''),
                'credit' => $v->type === 'receipt' ? (float) $v->amount : 0.0,
                'debit' => $v->type === 'payment' ? (float) $v->amount : 0.0,
                'url' => route('vouchers.print', $v),
            ]);
        }

        $running = 0.0;
        $ledgerEntries = $entries->sortBy([
            ['date', 'asc'],
            ['sort_id', 'asc'],
        ])->map(function ($row) use (&$running) {
            $running += $row['credit'] - $row['debit'];
            $row['balance'] = $running;
            return $row;
        })->values();

        $totalDuty = (float) $orders->sum('duty');
        $totalAssessment = (float) $orders->sum('assessable_value');
        $totalCommission = (float) $orders->sum('insurance_commission_amount');
        $totalPaid = (float) $vouchers->where('type', 'payment')->sum('amount');
        $balance = $insOb + $totalCommission - $totalPaid;

        return view('insurance_companies.show', [
            'company' => $insuranceCompany,
            'orders' => $orders->sortByDesc('order_date')->values(),
            'ledgerEntries' => $ledgerEntries,
            'totalDuty' => $totalDuty,
            'totalAssessment' => $totalAssessment,
            'totalCommission' => $totalCommission,
            'totalPaid' => $totalPaid,
            'balance' => $balance,
        ]);
    }

    public function edit(InsuranceCompany $insuranceCompany)
    {
        return view('insurance_companies.form', ['company' => $insuranceCompany]);
    }

    public function update(Request $request, InsuranceCompany $insuranceCompany)
    {
        $oldName = $insuranceCompany->name;
        $data = $this->validated($request, $insuranceCompany->id);
        $data['default_commission_pct'] = $data['default_commission_pct'] ?? 0;
        $insuranceCompany->update($data);

        if ($oldName !== $insuranceCompany->name) {
            JobOrder::where('insurance_company', $oldName)->update(['insurance_company' => $insuranceCompany->name]);
        }

        log_activity('insurance', "Insurance company {$insuranceCompany->name} updated");

        return redirect()->route('insurance-companies.index')->with('success', "Insurance company {$insuranceCompany->name} update ho gayi.");
    }

    public function destroy(InsuranceCompany $insuranceCompany)
    {
        $hasJobs = JobOrder::whereRaw('LOWER(TRIM(insurance_company)) = ?', [strtolower(trim($insuranceCompany->name))])->exists();
        if ($hasJobs) {
            return back()->with('error', 'Is insurance company ke job orders mojood hain, delete nahi ho sakti.');
        }

        $name = $insuranceCompany->name;
        $insuranceCompany->delete();
        log_activity('insurance', "Insurance company {$name} deleted");

        return redirect()->route('insurance-companies.index')->with('success', "Insurance company {$name} delete ho gayi.");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('insurance_companies', 'name')->ignore($ignoreId)],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'default_commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_account' => ['nullable', 'string', 'max:150'],
            'opening_balance' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['opening_balance'] = $data['opening_balance'] ?? 0;

        return $data;
    }
}
