<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->timestamps();
            });
        }

        $defaults = [
            'Custom Expense (A/O)',
            'Custom Expense (P/A)',
            'Custom Expense (D/C)',
            'Custom Expense (Other)',
            'Diesel',
            'Port Charges',
            'Shipping Line',
            'Transport Fare',
            'Repairs & Maintenance',
            'Loading / Unloading',
            'Office',
            'Utilities',
            'Food',
            'Misc',
        ];

        $now = now();
        foreach ($defaults as $name) {
            DB::table('expense_categories')->updateOrInsert(
                ['name' => $name],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};
