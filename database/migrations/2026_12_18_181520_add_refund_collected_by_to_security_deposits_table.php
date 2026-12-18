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
        Schema::table('security_deposits', function (Blueprint $table) {
            $table->string('refund_collected_by', 30)->nullable()->default('office')->after('refund_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('security_deposits', function (Blueprint $table) {
            $table->dropColumn('refund_collected_by');
        });
    }
};
