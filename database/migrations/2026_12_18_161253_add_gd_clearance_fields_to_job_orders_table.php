<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            $table->string('gd_no', 100)->nullable()->after('vessel_eta');
            $table->date('gd_date')->nullable()->after('gd_no');
            $table->string('gd_status', 30)->nullable()->default('pending')->after('gd_date');
            $table->text('gd_remarks')->nullable()->after('gd_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            $table->dropColumn(['gd_no', 'gd_date', 'gd_status', 'gd_remarks']);
        });
    }
};
