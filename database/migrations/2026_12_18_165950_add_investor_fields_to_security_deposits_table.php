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
            $table->string('paid_by', 20)->default('office')->after('deposit_date');
            $table->foreignId('investor_id')->nullable()->after('paid_by')->constrained('investors')->nullOnDelete();
            $table->decimal('investor_commission_pct', 5, 2)->default(0)->after('investor_id');
            $table->decimal('investor_commission_amount', 12, 2)->default(0)->after('investor_commission_pct');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('security_deposits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('investor_id');
            $table->dropColumn(['paid_by', 'investor_commission_pct', 'investor_commission_amount']);
        });
    }
};
