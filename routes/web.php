<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\InsuranceCompanyController;
use App\Http\Controllers\JobOrderController;
use App\Http\Controllers\PortController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShippingLineController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffPortalController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

// Guest
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

// Authenticated (all roles)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    Route::get('/change-password', [ProfileController::class, 'showPassword'])->name('password.form');
    Route::post('/change-password', [ProfileController::class, 'updatePassword'])->name('password.update');

    // Create routes must be declared before {id} routes
    Route::middleware('role:admin,accountant')->group(function () {
        Route::get('/job-orders/create', [JobOrderController::class, 'create'])->name('job-orders.create');
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::get('/deposits/create', [DepositController::class, 'create'])->name('deposits.create');
        Route::get('/investors/create', [InvestorController::class, 'create'])->name('investors.create');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
    });

    // Job Orders
    Route::get('/job-orders', [JobOrderController::class, 'index'])->name('job-orders.index');
    Route::get('/job-orders/print', [JobOrderController::class, 'printList'])->name('job-orders.print-list');
    Route::get('/job-orders/{jobOrder}', [JobOrderController::class, 'show'])->name('job-orders.show');
    Route::get('/job-orders/{jobOrder}/print', [JobOrderController::class, 'print'])->name('job-orders.print');
    Route::get('/job-orders/{jobOrder}/bill', [JobOrderController::class, 'bill'])->name('job-orders.bill');
    Route::get('/job-orders/{jobOrder}/lifting-letter', [JobOrderController::class, 'liftingLetter'])->name('job-orders.lifting-letter');
    Route::get('/job-orders/{jobOrder}/lifting-letter/attachment/{index}', [JobOrderController::class, 'viewLiftingAttachment'])->name('job-orders.lifting-letter.attachment');

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/customers/{customer}/print', [CustomerController::class, 'print'])->name('customers.print');

    // Deposits
    Route::get('/deposits', [DepositController::class, 'index'])->name('deposits.index');
    Route::get('/empty-returns', [DepositController::class, 'emptyReturns'])->name('empty-returns.index');
    Route::get('/deposits/{deposit}', [DepositController::class, 'show'])->name('deposits.show');
    Route::get('/deposits/{deposit}/print', [DepositController::class, 'print'])->name('deposits.print');
    Route::get('/shipping-lines', [ShippingLineController::class, 'index'])->name('shipping-lines.index');
    Route::get('/shipping-lines/{shippingLine}/print', [ShippingLineController::class, 'print'])->name('shipping-lines.print');

    // Insurance Companies
    Route::get('/insurance-companies', [InsuranceCompanyController::class, 'index'])->name('insurance-companies.index');

    // Transport
    Route::get('/transport', [TransportController::class, 'index'])->name('transport.index');
    Route::get('/transport/{transport}/print', [TransportController::class, 'print'])->name('transport.print');
    Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');

    // Port
    Route::get('/port', [PortController::class, 'index'])->name('port.index');
    Route::get('/port/{port}/print', [PortController::class, 'print'])->name('port.print');

    // Investors
    Route::get('/investors', [InvestorController::class, 'index'])->name('investors.index');
    Route::get('/investors/print', [InvestorController::class, 'print'])->name('investors.print');
    Route::get('/investors/{investor}', [InvestorController::class, 'show'])->name('investors.show');
    Route::get('/investors/{investor}/print', [InvestorController::class, 'printStatement'])->name('investors.print-statement');

    // Expenses
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/print', [ExpenseController::class, 'print'])->name('expenses.print');
    Route::get('/expenses/{expense}/print', [ExpenseController::class, 'printOne'])->name('expenses.print-one');

    // Vouchers
    Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::get('/vouchers/create', [VoucherController::class, 'create'])->name('vouchers.create');
    Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
    Route::get('/vouchers/print', [VoucherController::class, 'printList'])->name('vouchers.print-list');
    Route::get('/vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print');

    // Finance accounts
    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/ledger/{account}', [AccountController::class, 'ledger'])->name('accounts.ledger');
    Route::get('/accounts/history/{account}', [AccountController::class, 'history'])->name('accounts.history');
    Route::get('/expense-categories', [FinanceController::class, 'expenseCategories'])->name('expense-categories.index');
    Route::post('/expense-categories', [FinanceController::class, 'storeExpenseCategory'])->name('expense-categories.store');
    Route::delete('/expense-categories/{expenseCategory}', [FinanceController::class, 'destroyExpenseCategory'])->name('expense-categories.destroy');
    Route::get('/cheques', [FinanceController::class, 'cheques'])->name('cheques.index');

    // Staff
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/staff-portal', [StaffPortalController::class, 'index'])->name('staff.portal');
    Route::post('/staff-portal/payment', [StaffPortalController::class, 'storePayment'])->name('staff.portal.payment');
    Route::post('/staff-portal/expense', [StaffPortalController::class, 'storeExpense'])->name('staff.portal.expense');
    Route::get('/staff/print', [StaffController::class, 'print'])->name('staff.print');
    Route::get('/staff/{staff}', [StaffController::class, 'show'])->name('staff.show');
    Route::get('/staff/{staff}/print', [StaffController::class, 'printStatement'])->name('staff.print-statement');

    // Reports & Ledgers
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/ledgers', [ReportController::class, 'ledgers'])->name('ledgers');
    Route::post('/reports/activity-status', [ReportController::class, 'updateActivityStatus'])->name('reports.activity-status');

    // Write access: admin + accountant
    Route::middleware('role:admin,accountant')->group(function () {
        Route::post('/job-orders', [JobOrderController::class, 'store'])->name('job-orders.store');
        Route::get('/job-orders/{jobOrder}/edit', [JobOrderController::class, 'edit'])->name('job-orders.edit');
        Route::put('/job-orders/{jobOrder}', [JobOrderController::class, 'update'])->name('job-orders.update');
        Route::post('/job-orders/{jobOrder}/bill', [JobOrderController::class, 'saveBill'])->name('job-orders.bill.save');
        Route::post('/job-orders/{jobOrder}/lifting-letter', [JobOrderController::class, 'saveLiftingLetter'])->name('job-orders.lifting-letter.save');
        Route::delete('/job-orders/{jobOrder}/lifting-letter/attachment', [JobOrderController::class, 'deleteLiftingAttachment'])->name('job-orders.lifting-letter.delete-attachment');
        Route::patch('/job-orders/{jobOrder}/status', [JobOrderController::class, 'updateStatus'])->name('job-orders.status');
        Route::delete('/job-orders/{jobOrder}', [JobOrderController::class, 'destroy'])->name('job-orders.destroy');

        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        Route::post('/customers/{customer}/payments', [CustomerController::class, 'storePayment'])->name('customers.payments.store');
        Route::delete('/payments/{payment}', [CustomerController::class, 'destroyPayment'])->name('payments.destroy');

        Route::post('/deposits', [DepositController::class, 'store'])->name('deposits.store');
        Route::get('/deposits/{deposit}/edit', [DepositController::class, 'edit'])->name('deposits.edit');
        Route::put('/deposits/{deposit}', [DepositController::class, 'update'])->name('deposits.update');
        Route::post('/deposits/{deposit}/apply-refund', [DepositController::class, 'applyRefund'])->name('deposits.apply-refund');
        Route::post('/deposits/{deposit}/refund', [DepositController::class, 'refund'])->name('deposits.refund');
        Route::delete('/deposits/{deposit}', [DepositController::class, 'destroy'])->name('deposits.destroy');

        Route::get('/shipping-lines/create', [ShippingLineController::class, 'create'])->name('shipping-lines.create');
        Route::post('/shipping-lines', [ShippingLineController::class, 'store'])->name('shipping-lines.store');
        Route::get('/shipping-lines/{shippingLine}/edit', [ShippingLineController::class, 'edit'])->name('shipping-lines.edit');
        Route::put('/shipping-lines/{shippingLine}', [ShippingLineController::class, 'update'])->name('shipping-lines.update');
        Route::delete('/shipping-lines/{shippingLine}', [ShippingLineController::class, 'destroy'])->name('shipping-lines.destroy');

        Route::get('/insurance-companies/create', [InsuranceCompanyController::class, 'create'])->name('insurance-companies.create');
        Route::post('/insurance-companies', [InsuranceCompanyController::class, 'store'])->name('insurance-companies.store');
        Route::get('/insurance-companies/{insuranceCompany}/edit', [InsuranceCompanyController::class, 'edit'])->name('insurance-companies.edit');
        Route::put('/insurance-companies/{insuranceCompany}', [InsuranceCompanyController::class, 'update'])->name('insurance-companies.update');
        Route::delete('/insurance-companies/{insuranceCompany}', [InsuranceCompanyController::class, 'destroy'])->name('insurance-companies.destroy');
        Route::get('/insurance-companies/{insuranceCompany}', [InsuranceCompanyController::class, 'show'])->name('insurance-companies.show');

        Route::get('/transport/create', [TransportController::class, 'create'])->name('transport.create');
        Route::post('/transport', [TransportController::class, 'store'])->name('transport.store');
        Route::get('/transport/{transport}/edit', [TransportController::class, 'edit'])->name('transport.edit');
        Route::put('/transport/{transport}', [TransportController::class, 'update'])->name('transport.update');
        Route::delete('/transport/{transport}', [TransportController::class, 'destroy'])->name('transport.destroy');

        Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');

        Route::get('/port/create', [PortController::class, 'create'])->name('port.create');
        Route::post('/port', [PortController::class, 'store'])->name('port.store');
        Route::get('/port/{port}/edit', [PortController::class, 'edit'])->name('port.edit');
        Route::put('/port/{port}', [PortController::class, 'update'])->name('port.update');
        Route::delete('/port/{port}', [PortController::class, 'destroy'])->name('port.destroy');

        Route::post('/investors', [InvestorController::class, 'store'])->name('investors.store');
        Route::get('/investors/{investor}/edit', [InvestorController::class, 'edit'])->name('investors.edit');
        Route::put('/investors/{investor}', [InvestorController::class, 'update'])->name('investors.update');
        Route::delete('/investors/{investor}', [InvestorController::class, 'destroy'])->name('investors.destroy');
        Route::post('/investors/{investor}/transactions', [InvestorController::class, 'storeTransaction'])->name('investors.transactions.store');
        Route::delete('/investor-transactions/{transaction}', [InvestorController::class, 'destroyTransaction'])->name('investor-transactions.destroy');

        Route::get('/expenses/voucher/{expenseNo}/edit', [ExpenseController::class, 'editVoucher'])->name('expenses.voucher.edit');
        Route::get('/expenses/batch-edit', [ExpenseController::class, 'batchEdit'])->name('expenses.batch-edit');
        Route::put('/expenses/batch-update', [ExpenseController::class, 'batchUpdate'])->name('expenses.batch-update');
        Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/accounting/journals/create', [VoucherController::class, 'createJournal'])->name('accounting.journals.create');
        Route::post('/accounting/journals', [VoucherController::class, 'storeJournal'])->name('accounting.journals.store');
        Route::get('/vouchers/{voucher}/edit', [VoucherController::class, 'edit'])->name('vouchers.edit');
        Route::put('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');

        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{account}/toggle', [AccountController::class, 'toggle'])->name('accounts.toggle');
        Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
        Route::post('/account-categories', [AccountController::class, 'storeCategory'])->name('account-categories.store');

        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');
        Route::post('/staff/{staff}/payments', [StaffController::class, 'storePayment'])->name('staff.payments.store');
        Route::delete('/staff-payments/{payment}', [StaffController::class, 'destroyPayment'])->name('staff-payments.destroy');
    });

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings/company', [SettingController::class, 'updateCompany'])->name('settings.company');
        Route::post('/settings/users', [SettingController::class, 'storeUser'])->name('settings.users.store');
        Route::get('/settings/users/{user}/edit', [SettingController::class, 'editUser'])->name('settings.users.edit');
        Route::put('/settings/users/{user}', [SettingController::class, 'updateUser'])->name('settings.users.update');
        Route::delete('/settings/users/{user}', [SettingController::class, 'destroyUser'])->name('settings.users.destroy');
    });
});

// TEMP-PREVIEW-ROUTE (remove after QA)
if (app()->environment('local')) {
    Route::get('/_preview-login', function () {
        auth()->loginUsingId((int) request('id', 1));
        return redirect(request('to', '/'));
    });
}
