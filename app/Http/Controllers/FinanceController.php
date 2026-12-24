<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Voucher;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function expenseCategories()
    {
        $categories = Expense::selectRaw('category, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total')
            ->groupBy('category')->orderByDesc('total')->get();
        $grandTotal = (float) $categories->sum('total');
        $savedCategories = ExpenseCategory::orderBy('name')->get();

        return view('finance.expense_categories', compact('categories', 'grandTotal', 'savedCategories'));
    }

    public function storeExpenseCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:expense_categories,name'],
        ]);

        $name = trim($data['name']);
        $category = ExpenseCategory::create(['name' => $name]);
        log_activity('expenses', "Expense category '{$category->name}' added");

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'category' => $category]);
        }

        return back()->with('success', "Category '{$category->name}' add ho gayi.");
    }

    public function destroyExpenseCategory(ExpenseCategory $expenseCategory)
    {
        $name = $expenseCategory->name;
        $expenseCategory->delete();
        log_activity('expenses', "Expense category '{$name}' deleted");

        return back()->with('success', "Category '{$name}' delete ho gayi.");
    }

    public function cheques()
    {
        $rows = collect();

        foreach (Voucher::where('payment_method', 'Cheque')->orderByDesc('voucher_date')->get() as $voucher) {
            $rows->push([
                'date' => $voucher->voucher_date,
                'no' => $voucher->voucher_no,
                'kind' => Voucher::typeLabel($voucher->type),
                'party' => $voucher->party,
                'reference' => $voucher->reference,
                'description' => $voucher->description,
                'amount' => (float) $voucher->amount,
                'url' => route('vouchers.print', $voucher),
            ]);
        }

        foreach (Expense::where('payment_method', 'Cheque')->orderByDesc('expense_date')->get() as $expense) {
            $rows->push([
                'date' => $expense->expense_date,
                'no' => $expense->expense_no,
                'kind' => 'Expense',
                'party' => $expense->category,
                'reference' => null,
                'description' => $expense->description,
                'amount' => (float) $expense->amount,
                'url' => route('expenses.print-one', $expense),
            ]);
        }

        $rows = $rows->sortByDesc('date')->values();
        $total = (float) $rows->sum('amount');

        return view('finance.cheques', compact('rows', 'total'));
    }
}
