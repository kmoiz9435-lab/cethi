<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('insurance_companies') && ! Schema::hasColumn('insurance_companies', 'payment_account')) {
            Schema::table('insurance_companies', function (Blueprint $table) {
                $table->string('payment_account', 150)->nullable()->after('default_commission_pct');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('insurance_companies') && Schema::hasColumn('insurance_companies', 'payment_account')) {
            Schema::table('insurance_companies', function (Blueprint $table) {
                $table->dropColumn('payment_account');
            });
        }
    }
};
