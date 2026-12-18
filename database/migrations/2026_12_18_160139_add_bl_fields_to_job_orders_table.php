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
            $table->string('bl_no', 100)->nullable()->after('description');
            $table->string('container_no', 100)->nullable()->after('bl_no');
            $table->unsignedInteger('no_of_packages')->nullable()->after('container_no');
            $table->date('document_received_date')->nullable()->after('no_of_packages');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_orders', function (Blueprint $table) {
            $table->dropColumn(['bl_no', 'container_no', 'no_of_packages', 'document_received_date']);
        });
    }
};
