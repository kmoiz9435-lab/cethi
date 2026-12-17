<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Investor;
use App\Models\InvestorTransaction;
use App\Models\JobOrder;
use App\Models\PortEntry;
use App\Models\SecurityDeposit;
use App\Models\Setting;
use App\Models\ShippingLine;
use App\Models\Staff;
use App\Models\StaffPayment;
use App\Models\Transport;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@cethibrother.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);
        User::create([
            'name' => 'Accountant',
            'email' => 'accountant@cethibrother.com',
            'password' => Hash::make('accountant123'),
            'role' => 'accountant',
        ]);
        User::create([
            'name' => 'Staff User',
            'email' => 'staff@cethibrother.com',
            'password' => Hash::make('staff123'),
            'role' => 'staff',
        ]);

        // Settings
        Setting::set('company_name', 'Cethi Brother');
        Setting::set('company_phone', '0300-1234567');
        Setting::set('company_email', 'info@cethibrother.com');
        Setting::set('company_address', 'Office 12, Port Road, Karachi, Pakistan');

        // Shipping Lines
        $lineNames = [
            ['Maersk Line', 'Imran Sheikh', '0300-1112233', 'imran@maersk.example'],
            ['MSC', 'Salman Raza', '0300-2223344', 'salman@msc.example'],
            ['CMA CGM', 'Nadia Khan', '0300-3334455', 'nadia@cmacgm.example'],
            ['Hapag-Lloyd', 'Fahad Ali', '0300-4445566', 'fahad@hl.example'],
            ['COSCO Shipping', 'Wang Li', '0300-5556677', 'wang@cosco.example'],
        ];
        $lines = [];
        foreach ($lineNames as [$name, $person, $phone, $email]) {
            $lines[$name] = ShippingLine::create([
                'name' => $name, 'contact_person' => $person, 'phone' => $phone, 'email' => $email,
            ]);
        }

        // Customers
        $customerData = [
            ['Ahmed Traders', 'Ahmed Traders (Pvt) Ltd', '0300-1234567', 'ahmed@traders.example', 'SITE Area, Karachi'],
            ['Hassan & Sons', 'Hassan & Sons Co.', '0301-2345678', 'hassan@sons.example', 'Gulshan-e-Iqbal, Karachi'],
            ['Global Imports', 'Global Imports Intl.', '0302-3456789', 'info@globalimports.example', 'Clifton, Karachi'],
            ['Al-Noor Corp.', 'Al-Noor Corporation', '0303-4567890', 'alnoor@corp.example', 'Blue Area, Islamabad'],
            ['Faisal Industries', 'Faisal Industries Ltd', '0304-5678901', 'faisal@industries.example', 'Korangi Industrial Area, Karachi'],
            ['Karachi Steel Mills', 'Karachi Steel Mills', '0305-6789012', 'sales@ksteel.example', 'Port Qasim, Karachi'],
            ['Indus Textiles', 'Indus Textiles Mills', '0306-7890123', 'info@industex.example', 'Faisalabad'],
            ['Pak Cargo House', 'Pak Cargo House', '0307-8901234', 'support@pakcargo.example', 'Multan Road, Lahore'],
        ];
        $customers = [];
        foreach ($customerData as [$name, $company, $phone, $email, $address]) {
            $customers[$name] = Customer::create([
                'name' => $name, 'company' => $company, 'phone' => $phone, 'email' => $email, 'address' => $address,
            ]);
        }

        // Vehicles
        $v1 = Vehicle::create(['vehicle_no' => 'TKA-1234', 'type' => '40ft Trailer', 'model' => 'Hino 2020', 'ownership' => 'company']);
        $v2 = Vehicle::create(['vehicle_no' => 'TKB-5678', 'type' => 'Prime Mover', 'model' => 'Isuzu 2019', 'ownership' => 'rented', 'owner_name' => 'Malik Transport Co.']);
        $v3 = Vehicle::create(['vehicle_no' => 'TKC-9012', 'type' => '20ft Trailer', 'model' => 'Master 2021', 'ownership' => 'company']);

        // Staff
        $staffData = [
            ['Muhammad Aslam', 'Driver', '0311-1111111', 45000, 120],
            ['Rashid Ali', 'Loader', '0312-2222222', 32000, 90],
            ['Fatima Noor', 'Accountant', '0313-3333333', 60000, 200],
            ['Usman Tariq', 'Operations Manager', '0314-4444444', 80000, 250],
            ['Bilal Ahmed', 'Gate Agent', '0315-5555555', 40000, 60],
        ];
        $staff = [];
        foreach ($staffData as $i => [$name, $desig, $phone, $salary, $daysAgo]) {
            $staff[$name] = Staff::create([
                'emp_no' => 'EMP-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'name' => $name, 'designation' => $desig, 'phone' => $phone,
                'joining_date' => $today->copy()->subDays($daysAgo),
                'salary' => $salary, 'is_active' => true,
            ]);
        }

        // Investors
        $inv1 = Investor::create(['name' => 'Haji Abdul Rehman', 'phone' => '0321-1111111', 'address' => 'Karachi']);
        $inv2 = Investor::create(['name' => 'Malik Zubair', 'phone' => '0322-2222222', 'address' => 'Lahore']);
        $inv3 = Investor::create(['name' => 'Tariq Mehmood', 'phone' => '0323-3333333', 'address' => 'Faisalabad']);

        InvestorTransaction::create(['investor_id' => $inv1->id, 'type' => 'investment', 'amount' => 15000000, 'txn_date' => $today->copy()->subDays(90), 'method' => 'Bank Transfer', 'notes' => 'Initial capital', 'created_by' => $admin->id]);
        InvestorTransaction::create(['investor_id' => $inv1->id, 'type' => 'profit', 'amount' => 750000, 'txn_date' => $today->copy()->subDays(10), 'method' => 'Bank Transfer', 'notes' => 'Q4 profit share', 'created_by' => $admin->id]);
        InvestorTransaction::create(['investor_id' => $inv2->id, 'type' => 'investment', 'amount' => 10000000, 'txn_date' => $today->copy()->subDays(80), 'method' => 'Cheque', 'notes' => 'Capital', 'created_by' => $admin->id]);
        InvestorTransaction::create(['investor_id' => $inv2->id, 'type' => 'withdrawal', 'amount' => 1000000, 'txn_date' => $today->copy()->subDays(20), 'method' => 'Bank Transfer', 'notes' => 'Partial withdrawal', 'created_by' => $admin->id]);
        InvestorTransaction::create(['investor_id' => $inv3->id, 'type' => 'investment', 'amount' => 5000000, 'txn_date' => $today->copy()->subDays(45), 'method' => 'Cash', 'notes' => 'Capital', 'created_by' => $admin->id]);

        // Job Orders (oldest -> newest)
        $orderData = [
            // desc, customer, size, qty, rate, status, daysAgo
            ['Raw Material Import', 'Faisal Industries', '20ft', 4, 88000, 'completed', 60],
            ['Auto Parts Shipment', 'Global Imports', '40ft', 2, 155000, 'completed', 50],
            ['General Cargo', 'Hassan & Sons', '40ft', 2, 160000, 'cancelled', 45],
            ['Machinery Parts', 'Ahmed Traders', '20ft', 2, 110000, 'completed', 38],
            ['Mixed Goods', 'Pak Cargo House', '20ft', 5, 90000, 'completed', 26],
            ['Cotton Bales Export', 'Indus Textiles', '40ft', 3, 170000, 'in_progress', 18],
            ['Steel Coils Import', 'Karachi Steel Mills', '40ft', 4, 175000, 'completed', 12],
            ['General Cargo', 'Faisal Industries', '20ft', 3, 85000, 'in_progress', 7],
            ['Import Clearance', 'Al-Noor Corp.', '40ft', 1, 210000, 'completed', 5],
            ['Steel Fabrication', 'Ahmed Traders', '40ft', 2, 180000, 'completed', 2],
            ['Machinery Shipment', 'Global Imports', '20ft', 8, 95000, 'pending', 1],
            ['Container Loading', 'Hassan & Sons', '40ft', 2, 165000, 'in_progress', 1],
        ];
        $orders = [];
        foreach ($orderData as $i => [$desc, $cust, $size, $qty, $rate, $status, $daysAgo]) {
            $no = 'JO-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
            $orders[$no] = JobOrder::create([
                'order_no' => $no,
                'customer_id' => $customers[$cust]->id,
                'description' => $desc,
                'size' => $size,
                'qty' => $qty,
                'rate' => $rate,
                'total_amount' => $qty * $rate,
                'status' => $status,
                'order_date' => $today->copy()->subDays($daysAgo),
                'delivery_date' => in_array($status, ['completed']) ? $today->copy()->subDays(max(0, $daysAgo - 4)) : null,
                'created_by' => $admin->id,
            ]);
        }

        // Security Deposits
        $depositData = [
            ['Maersk Line', 'JO-0007', 'MSCU2233445', '20ft', 140000, 6, 'pending', null, 0, null, null, null],
            ['COSCO Shipping', 'JO-0006', 'CSLU1122334', '40ft', 260000, 10, 'pending', null, 0, null, null, null],
            ['CMA CGM', 'JO-0011', 'CMAU5544332', '20ft', 150000, 15, 'partial', 4, 120000, 2, 'Cleaning & repair charges', null],
            ['MSC', 'JO-0012', 'MSKU7654321', '40ft', 300000, 20, 'pending', null, 0, null, null, null],
            ['Maersk Line', 'JO-0010', 'MSCU1234567', '40ft', 250000, 25, 'refunded', 8, 250000, 6, null, 'Full refund received'],
            ['Hapag-Lloyd', 'JO-0007', 'HLXU9988776', '40ft', 280000, 30, 'refunded', 15, 280000, 12, null, null],
            ['MSC', 'JO-0005', 'MSKU3344556', '40ft', 290000, 40, 'refunded', 20, 290000, 18, null, null],
            ['CMA CGM', 'JO-0001', 'CMAU1122998', '20ft', 130000, 55, 'partial', 30, 115000, 27, 'Detention charges', null],
        ];
        foreach ($depositData as $i => [$line, $orderNo, $container, $size, $amount, $daysAgo, $status, $emptyDays, $refund, $refundDays, $reason, $remarks]) {
            $paid = $status !== 'pending';
            SecurityDeposit::create([
                'deposit_no' => 'SD-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'shipping_line_id' => $lines[$line]->id,
                'job_order_id' => $orders[$orderNo]->id,
                'container_no' => $container,
                'container_size' => $size,
                'deposit_amount' => $amount,
                'deposit_date' => $today->copy()->subDays($daysAgo),
                'status' => $status,
                'empty_return_date' => $paid ? $today->copy()->subDays($emptyDays) : null,
                'refund_amount' => $paid ? $refund : 0,
                'refund_date' => $paid && $refund > 0 ? $today->copy()->subDays($refundDays) : null,
                'deduction_reason' => $reason,
                'remarks' => $remarks,
                'created_by' => $admin->id,
            ]);
        }

        // Transport Trips
        $tripData = [
            ['JO-0012', $v2, 'Karachi Port', 'Faisalabad', 1, 'in_transit', 95000, 48000, 4000, 'Nadeem Driver', '0333-1111111'],
            ['JO-0010', $v1, 'Karachi Port', 'Lahore', 2, 'completed', 85000, 42000, 5000, 'Muhammad Aslam', '0311-1111111'],
            ['JO-0009', $v1, 'Port Qasim', 'Multan', 4, 'completed', 80000, 40000, 3000, 'Muhammad Aslam', '0311-1111111'],
            ['JO-0008', $v3, 'Karachi Port', 'Sukkur', 6, 'completed', 60000, 30000, 2000, 'Rashid Ali', '0312-2222222'],
            ['JO-0007', $v1, 'Karachi Port', 'Islamabad', 11, 'completed', 110000, 55000, 6000, 'Muhammad Aslam', '0311-1111111'],
            ['JO-0006', $v2, 'Karachi Port', 'Hyderabad', 14, 'completed', 45000, 22000, 1500, 'Nadeem Driver', '0333-1111111'],
            ['JO-0005', $v3, 'Karachi Port', 'Lahore', 22, 'completed', 90000, 45000, 3500, 'Rashid Ali', '0312-2222222'],
            ['JO-0002', $v1, 'Karachi Port', 'Sialkot', 46, 'completed', 100000, 50000, 4000, 'Muhammad Aslam', '0311-1111111'],
        ];
        foreach ($tripData as $i => [$orderNo, $vehicle, $from, $to, $daysAgo, $status, $fare, $diesel, $other, $driver, $phone]) {
            Transport::create([
                'trip_no' => 'TR-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'vehicle_id' => $vehicle->id,
                'job_order_id' => $orders[$orderNo]->id,
                'driver_name' => $driver,
                'driver_phone' => $phone,
                'from_location' => $from,
                'to_location' => $to,
                'trip_date' => $today->copy()->subDays($daysAgo),
                'fare_amount' => $fare,
                'diesel_amount' => $diesel,
                'other_expense' => $other,
                'status' => $status,
                'created_by' => $admin->id,
            ]);
        }

        // Port Entries
        $portData = [
            ['gate_in', 'MSCU1234567', 'Maersk Line', 'JO-0010', 'Karachi Port', 27, 45000, 'Import container gate in'],
            ['gate_in', 'HLXU9988776', 'Hapag-Lloyd', 'JO-0007', 'Karachi Port', 28, 47000, 'Steel coils gate in'],
            ['gate_out', 'MSKU7654321', 'MSC', 'JO-0012', 'Karachi Port', 18, 52000, 'Loaded container gate out'],
            ['gate_in', 'CSLU1122334', 'COSCO Shipping', 'JO-0006', 'QICT', 10, 40000, 'Cotton bales gate in'],
            ['empty_return', 'MSCU1234567', 'Maersk Line', 'JO-0010', 'Karachi Port', 8, 12000, 'Empty container returned'],
            ['empty_return', 'CMAU5544332', 'CMA CGM', 'JO-0011', 'QICT', 4, 18000, 'Empty return after de-stuffing'],
        ];
        foreach ($portData as $i => [$type, $container, $line, $orderNo, $port, $daysAgo, $charges, $desc]) {
            PortEntry::create([
                'entry_no' => 'PE-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'entry_type' => $type,
                'container_no' => $container,
                'shipping_line_id' => $lines[$line]->id,
                'job_order_id' => $orders[$orderNo]->id,
                'port_name' => $port,
                'entry_date' => $today->copy()->subDays($daysAgo),
                'charges' => $charges,
                'description' => $desc,
                'created_by' => $admin->id,
            ]);
        }

        // Expenses
        $expenseData = [
            ['Diesel', 'Diesel for TKA-1234', 42000, 20, 'JO-0010', $v1, 'Cash'],
            ['Port Charges', 'Port Qasim THC charges', 38000, 8, 'JO-0009', null, 'Bank Transfer'],
            ['Office', 'Office rent', 85000, 5, null, null, 'Bank Transfer'],
            ['Repairs & Maintenance', 'Trailer tire repair', 28000, 12, null, $v2, 'Cash'],
            ['Loading / Unloading', 'Loading labor charges', 35000, 10, 'JO-0008', null, 'Cash'],
            ['Diesel', 'Fuel for TKB-5678', 48000, 20, 'JO-0012', $v2, 'Cash'],
            ['Utilities', 'Electricity bill', 22000, 3, null, null, 'Online'],
            ['Food', 'Office food & tea', 9500, 1, null, null, 'Cash'],
            ['Port Charges', 'Port handling charges', 33000, 25, 'JO-0007', null, 'Bank Transfer'],
            ['Misc', 'Documentation & misc', 12000, 6, null, null, 'Cash'],
            ['Diesel', 'Diesel for long trip', 40000, 38, 'JO-0004', $v1, 'Cash'],
            ['Office', 'Office rent (last month)', 85000, 36, null, null, 'Bank Transfer'],
        ];
        foreach ($expenseData as $i => [$cat, $desc, $amount, $daysAgo, $orderNo, $vehicle, $method]) {
            Expense::create([
                'expense_no' => 'EX-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'category' => $cat,
                'description' => $desc,
                'amount' => $amount,
                'expense_date' => $today->copy()->subDays($daysAgo),
                'job_order_id' => $orderNo ? $orders[$orderNo]->id : null,
                'vehicle_id' => $vehicle ? $vehicle->id : null,
                'payment_method' => $method,
                'created_by' => $admin->id,
            ]);
        }

        // Customer Payments
        $paymentData = [
            ['Faisal Industries', 'JO-0001', 352000, 55, 'Bank Transfer', 'TRX-1001'],
            ['Global Imports', 'JO-0002', 310000, 46, 'Bank Transfer', 'TRX-1002'],
            ['Ahmed Traders', 'JO-0004', 220000, 35, 'Cheque', 'CHQ-4455'],
            ['Pak Cargo House', 'JO-0005', 450000, 24, 'Bank Transfer', 'TRX-1003'],
            ['Indus Textiles', 'JO-0006', 200000, 15, 'Bank Transfer', 'TRX-1004'],
            ['Karachi Steel Mills', 'JO-0007', 500000, 10, 'Bank Transfer', 'TRX-1005'],
            ['Ahmed Traders', 'JO-0010', 300000, 10, 'Bank Transfer', 'TRX-1006'],
            ['Al-Noor Corp.', 'JO-0009', 210000, 4, 'Cheque', 'CHQ-4488'],
            ['Ahmed Traders', null, 150000, 5, 'Cash', null],
            ['Hassan & Sons', 'JO-0012', 100000, 12, 'Cash', null],
            ['Faisal Industries', 'JO-0008', 200000, 6, 'Bank Transfer', 'TRX-1007'],
        ];
        foreach ($paymentData as [$cust, $orderNo, $amount, $daysAgo, $method, $ref]) {
            CustomerPayment::create([
                'customer_id' => $customers[$cust]->id,
                'job_order_id' => $orderNo ? $orders[$orderNo]->id : null,
                'amount' => $amount,
                'payment_date' => $today->copy()->subDays($daysAgo),
                'method' => $method,
                'reference' => $ref,
                'created_by' => $admin->id,
            ]);
        }

        // Staff Payments
        $lastMonth = $today->copy()->subMonthNoOverflow();
        $staffPayments = [
            ['Muhammad Aslam', 'salary', 45000, 32, $lastMonth->format('Y-m'), 'Salary last month'],
            ['Rashid Ali', 'salary', 32000, 32, $lastMonth->format('Y-m'), 'Salary last month'],
            ['Fatima Noor', 'salary', 60000, 32, $lastMonth->format('Y-m'), 'Salary last month'],
            ['Usman Tariq', 'salary', 80000, 32, $lastMonth->format('Y-m'), 'Salary last month'],
            ['Bilal Ahmed', 'salary', 40000, 32, $lastMonth->format('Y-m'), 'Salary last month'],
            ['Muhammad Aslam', 'advance', 10000, 5, null, 'Emergency advance'],
            ['Rashid Ali', 'bonus', 5000, 3, null, 'Eid bonus'],
            ['Fatima Noor', 'salary', 60000, 2, $today->format('Y-m'), 'Salary this month'],
        ];
        foreach ($staffPayments as [$name, $type, $amount, $daysAgo, $month, $notes]) {
            StaffPayment::create([
                'staff_id' => $staff[$name]->id,
                'type' => $type,
                'amount' => $amount,
                'pay_date' => $today->copy()->subDays($daysAgo),
                'for_month' => $month,
                'notes' => $notes,
                'created_by' => $admin->id,
            ]);
        }

        // Activities
        $activities = [
            ['job_order', 'Job Order JO-0012 created for Hassan & Sons', 1],
            ['port', 'Port Entry PE-0006 added (Empty return)', 8],
            ['deposit', 'Deposit SD-0003: refund PKR 120,000 recorded (deduction PKR 30,000)', 2],
            ['expense', 'Expense EX-0006 of PKR 48,000 recorded (Diesel)', 20],
            ['transport', 'New Transport Trip TR-0001 created', 1],
            ['deposit', 'Security Deposit SD-0005 of PKR 300,000 paid to MSC', 20],
            ['payment', 'Payment PKR 500,000 received from Karachi Steel Mills', 10],
            ['job_order', 'Job Order JO-0007 marked as Completed', 6],
        ];
        foreach ($activities as [$type, $desc, $daysAgo]) {
            $a = Activity::create(['user_id' => $admin->id, 'type' => $type, 'description' => $desc]);
            $a->forceFill([
                'created_at' => $today->copy()->subDays($daysAgo)->setTime(11, 30),
                'updated_at' => $today->copy()->subDays($daysAgo)->setTime(11, 30),
            ])->save();
        }
    }
}
