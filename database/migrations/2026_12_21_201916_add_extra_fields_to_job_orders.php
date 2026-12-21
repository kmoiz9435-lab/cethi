<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('job_orders', 'free_days')) {
                $table->integer('free_days')->nullable()->after('no_of_packages');
            }
            if (! Schema::hasColumn('job_orders', 'gd_weight')) {
                $table->string('gd_weight', 50)->nullable()->after('gd_date');
            }
            if (! Schema::hasColumn('job_orders', 'marka')) {
                $table->string('marka', 150)->nullable()->after('consignee_name');
            }
            if (! Schema::hasColumn('job_orders', 'return_date')) {
                $table->date('return_date')->nullable()->after('delivery_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            foreach (['free_days', 'gd_weight', 'marka', 'return_date'] as $col) {
                if (Schema::hasColumn('job_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
