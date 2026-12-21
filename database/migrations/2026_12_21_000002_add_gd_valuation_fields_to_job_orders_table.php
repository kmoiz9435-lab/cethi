<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            $table->string('commodity', 255)->nullable()->after('gd_remarks');
            $table->decimal('assessable_value', 14, 2)->default(0)->after('commodity');
            $table->decimal('insurance', 14, 2)->default(0)->after('assessable_value');
        });
    }

    public function down(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            $table->dropColumn(['commodity', 'assessable_value', 'insurance']);
        });
    }
};
