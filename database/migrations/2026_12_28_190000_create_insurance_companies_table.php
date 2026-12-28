<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('insurance_companies')) {
            Schema::create('insurance_companies', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('contact_person', 150)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 150)->nullable();
                $table->decimal('default_commission_pct', 5, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        $defaults = collect(['Shaheen Insurance Pvt Ltd', 'Crescent Star Insurance']);
        if (Schema::hasTable('job_orders')) {
            $existing = DB::table('job_orders')
                ->whereNotNull('insurance_company')
                ->where('insurance_company', '!=', '')
                ->distinct()
                ->pluck('insurance_company');
            $defaults = $defaults->merge($existing)->unique()->values();
        }

        $now = now();
        foreach ($defaults as $name) {
            DB::table('insurance_companies')->updateOrInsert(
                ['name' => trim($name)],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_companies');
    }
};
