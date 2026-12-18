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
            $table->string('do_status', 30)->nullable()->default('pending')->after('release_order_date');
            $table->decimal('do_payment_amount', 12, 2)->nullable()->after('do_status');
            $table->date('do_payment_date')->nullable()->after('do_payment_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            $table->dropColumn(['do_status', 'do_payment_amount', 'do_payment_date']);
        });
    }
};
