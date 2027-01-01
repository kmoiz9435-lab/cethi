<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'transports',
        'shipping_lines',
        'insurance_companies',
        'customers',
        'investors',
        'staff',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'opening_balance')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->decimal('opening_balance', 14, 2)->default(0);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'opening_balance')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('opening_balance');
                });
            }
        }
    }
};
