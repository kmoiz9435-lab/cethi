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
            $table->timestamp('application_sent_at')->nullable()->after('detention_amount');
            $table->text('application_note')->nullable()->after('application_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('security_deposits', function (Blueprint $table) {
            $table->dropColumn(['application_sent_at', 'application_note']);
        });
    }
};
