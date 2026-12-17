<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\InvestorTransaction;
use App\Models\JobOrder;
use App\Models\PortEntry;
use App\Models\SecurityDeposit;
use App\Models\Transport;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $jobOrders = JobOrder::count();
        $customers = Customer::count();
        $transports = Transport::count();
        $portEntries = PortEntry::count();
        $totalExpenses = (float) Expense::sum('amount');

        $investment = (float) InvestorTransaction::where('type', 'investment')->sum('amount')
            - (float) InvestorTransaction::where('type', 'withdrawal')->sum('amount');

        $delta = function (string $model, string $dateColumn) use ($monthStart, $now, $lastMonthStart, $lastMonthEnd) {
            $current = $model::whereBetween($dateColumn, [$monthStart, $now])->count();
            $last = $model::whereBetween($dateColumn, [$lastMonthStart, $lastMonthEnd])->count();
            return $current === 0 && $last === 0 ? 0 : ($last === 0 ? 100 : (int) round((($current - $last) / $last) * 100));
        };

        $expenseDelta = (function () use ($monthStart, $now, $lastMonthStart, $lastMonthEnd, $totalExpenses) {
            $thisM = (float) Expense::whereBetween('expense_date', [$monthStart->toDateString(), $now->toDateString()])->sum('amount');
            $lastM = (float) Expense::whereBetween('expense_date', [$lastMonthStart->toDateString(), $lastMonthEnd->toDateString()])->sum('amount');
            if ($lastM == 0) {
                return $thisM > 0 ? 100 : 0;
            }
            return (int) round((($thisM - $lastM) / $lastM) * 100);
        })();

        $statusCounts = JobOrder::statusCounts();

        $recentOrders = JobOrder::with('customer')->orderByDesc('order_date')->orderByDesc('id')->limit(5)->get();
        $activities = Activity::with('user')->orderByDesc('id')->limit(6)->get();
        $depositTotals = SecurityDeposit::totals();

        // Finance cards
        $billed = (float) JobOrder::where('status', '!=', 'cancelled')->sum('total_amount');
        $received = (float) CustomerPayment::sum('amount');
        $customerDue = max(0, $billed - $received);
        $receivables = $customerDue + $depositTotals['outstanding'];

        $monthlyPayroll = (float) \App\Models\Staff::where('is_active', true)->sum('salary');
        $paidSalaryThisMonth = (float) \App\Models\StaffPayment::where('type', 'salary')
            ->where('for_month', $now->format('Y-m'))->sum('amount');
        $payables = max(0, $monthlyPayroll - $paidSalaryThisMonth);
        $netBalance = $receivables - $payables;

        // Notification data
        $pendingDeposits = SecurityDeposit::whereIn('status', ['pending', 'partial'])->count();
        $pendingOrders = JobOrder::where('status', 'pending')->count();
        $notificationCount = $pendingDeposits + $pendingOrders;

        return view('dashboard', compact(
            'jobOrders', 'customers', 'transports', 'portEntries', 'totalExpenses', 'investment',
            'expenseDelta', 'statusCounts', 'recentOrders', 'activities', 'depositTotals',
            'receivables', 'payables', 'netBalance', 'customerDue', 'pendingDeposits', 'pendingOrders',
            'notificationCount', 'delta'
        ) + [
            'jobDelta' => $delta(JobOrder::class, 'order_date'),
            'customerDelta' => $delta(Customer::class, 'created_at'),
            'transportDelta' => $delta(Transport::class, 'trip_date'),
            'portDelta' => $delta(PortEntry::class, 'entry_date'),
        ]);
    }
}
