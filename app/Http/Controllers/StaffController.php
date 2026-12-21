<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\StaffPayment;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $staff = $this->filteredQuery($request)->orderBy('name')->paginate(10)->withQueryString();
        $activeCount = Staff::where('is_active', true)->count();
        $monthlySalary = (float) Staff::where('is_active', true)->sum('salary');

        return view('staff.index', compact('staff', 'activeCount', 'monthlySalary'));
    }

    public function print(Request $request)
    {
        $staff = $this->filteredQuery($request)->orderBy('name')->get();

        return view('staff.print', [
            'staff' => $staff,
            'activeCount' => Staff::where('is_active', true)->count(),
            'monthlySalary' => (float) Staff::where('is_active', true)->sum('salary'),
        ]);
    }

    public function printStatement(Staff $staff)
    {
        $staff->load(['payments' => fn ($q) => $q->orderByDesc('pay_date')->orderByDesc('id')]);
        $totals = [
            'salary' => (float) $staff->payments->where('type', 'salary')->sum('amount'),
            'advance' => (float) $staff->payments->where('type', 'advance')->sum('amount'),
            'bonus' => (float) $staff->payments->where('type', 'bonus')->sum('amount'),
        ];

        return view('staff.print_statement', ['member' => $staff, 'totals' => $totals]);
    }

    private function filteredQuery(Request $request)
    {
        $query = Staff::query()
            ->withSum(['payments as salary_paid' => fn ($q) => $q->where('type', 'salary')], 'amount')
            ->withSum(['payments as advance_paid' => fn ($q) => $q->where('type', 'advance')], 'amount')
            ->withSum(['payments as bonus_paid' => fn ($q) => $q->where('type', 'bonus')], 'amount');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('emp_no', 'like', "%{$q}%")
                    ->orWhere('designation', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        return $query;
    }

    public function create()
    {
        return view('staff.form', ['member' => new Staff(['joining_date' => now()->toDateString(), 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['emp_no'] = next_number(Staff::class, 'emp_no', 'EMP', 3);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['daily_payment'] = $data['daily_payment'] ?? 0;

        if ($request->filled('portal_password') && ! empty($data['email'])) {
            $user = \App\Models\User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => \Illuminate\Support\Facades\Hash::make($request->portal_password),
                    'role' => 'staff',
                ]
            );
            $data['user_id'] = $user->id;
        }

        $member = Staff::create($data);

        if ($member->daily_payment > 0 && $request->boolean('assign_today', true)) {
            StaffPayment::create([
                'staff_id' => $member->id,
                'amount' => $member->daily_payment,
                'type' => 'daily',
                'pay_date' => now()->toDateString(),
                'payment_method' => 'cash',
                'notes' => 'Initial daily payment assigned',
                'created_by' => auth()->id(),
            ]);
        }

        log_activity('staff', "Staff member {$member->name} added");

        return redirect()->route('staff.show', $member)->with('success', 'Staff member add ho gaya.');
    }

    public function show(Staff $staff)
    {
        $staff->load(['payments' => fn ($q) => $q->orderByDesc('pay_date')->orderByDesc('id')]);
        $totals = [
            'salary' => (float) $staff->payments->where('type', 'salary')->sum('amount'),
            'advance' => (float) $staff->payments->where('type', 'advance')->sum('amount'),
            'bonus' => (float) $staff->payments->where('type', 'bonus')->sum('amount'),
        ];

        return view('staff.show', ['member' => $staff, 'totals' => $totals]);
    }

    public function edit(Staff $staff)
    {
        return view('staff.form', ['member' => $staff]);
    }

    public function update(Request $request, Staff $staff)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        $staff->update($data);
        log_activity('staff', "Staff member {$staff->name} updated");

        return redirect()->route('staff.show', $staff)->with('success', 'Staff member update ho gaya.');
    }

    public function destroy(Staff $staff)
    {
        $name = $staff->name;
        $staff->delete();
        log_activity('staff', "Staff member {$name} deleted");

        return redirect()->route('staff.index')->with('success', "Staff member {$name} delete ho gaya.");
    }

    public function storePayment(Request $request, Staff $staff)
    {
        $data = $request->validate([
            'type' => ['required', 'in:salary,advance,bonus'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'pay_date' => ['required', 'date'],
            'for_month' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['staff_id'] = $staff->id;
        $data['created_by'] = auth()->id();
        StaffPayment::create($data);
        log_activity('staff', status_label($data['type']) . ' ' . pkr($data['amount']) . " paid to {$staff->name}");

        return back()->with('success', 'Payment record ho gayi.');
    }

    public function destroyPayment(StaffPayment $payment)
    {
        $staffId = $payment->staff_id;
        $payment->delete();
        log_activity('staff', 'Staff payment entry deleted');

        return redirect()->route('staff.show', $staffId)->with('success', 'Payment entry delete ho gayi.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'joining_date' => ['nullable', 'date'],
            'salary' => ['required', 'numeric', 'min:0'],
            'daily_payment' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
