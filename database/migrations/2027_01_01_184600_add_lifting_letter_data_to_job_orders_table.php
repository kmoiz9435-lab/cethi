<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_orders') && ! Schema::hasColumn('job_orders', 'lifting_letter_data')) {
            Schema::table('job_orders', function (Blueprint $table) {
                $table->json('lifting_letter_data')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('job_orders') && Schema::hasColumn('job_orders', 'lifting_letter_data')) {
            Schema::table('job_orders', function (Blueprint $table) {
                $table->dropColumn('lifting_letter_data');
            });
        }
    }
};
