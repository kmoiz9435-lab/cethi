<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            foreach (['custom_expense_ao', 'custom_expense_pa', 'custom_expense_dc', 'custom_expense_other'] as $col) {
                if (! Schema::hasColumn('job_orders', $col)) {
                    $table->decimal($col, 12, 2)->default(0)->after('custom_expense');
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            foreach (['custom_expense_ao', 'custom_expense_pa', 'custom_expense_dc', 'custom_expense_other'] as $col) {
                if (Schema::hasColumn('job_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
