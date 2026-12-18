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
            $table->unsignedInteger('free_days')->default(0)->after('deposit_date');
            $table->decimal('detention_rate_per_day', 10, 2)->default(0)->after('free_days');
            $table->unsignedInteger('detention_days')->default(0)->after('empty_return_date');
            $table->decimal('detention_amount', 12, 2)->default(0)->after('detention_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('security_deposits', function (Blueprint $table) {
            $table->dropColumn(['free_days', 'detention_rate_per_day', 'detention_days', 'detention_amount']);
        });
    }
};
