<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('job_orders', 'insurance_commission_percent')) {
                $table->decimal('insurance_commission_percent', 5, 2)->default(0)->after('insurance');
            }
            if (! Schema::hasColumn('job_orders', 'insurance_commission_amount')) {
                $table->decimal('insurance_commission_amount', 12, 2)->default(0)->after('insurance_commission_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            if (Schema::hasColumn('job_orders', 'insurance_commission_amount')) {
                $table->dropColumn('insurance_commission_amount');
            }
            if (Schema::hasColumn('job_orders', 'insurance_commission_percent')) {
                $table->dropColumn('insurance_commission_percent');
            }
        });
    }
};
