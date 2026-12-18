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
        Schema::table('transports', function (Blueprint $table) {
            $table->string('transport_name', 150)->nullable()->after('trip_no');
            $table->string('transport_phone', 50)->nullable()->after('transport_name');
            $table->string('transport_address', 255)->nullable()->after('transport_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transports', function (Blueprint $table) {
            $table->dropColumn(['transport_name', 'transport_phone', 'transport_address']);
        });
    }
};
