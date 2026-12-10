<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_api_sources', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('payroll_company_code', 50)->unique();
            $table->string('display_name', 100);
            $table->string('base_url', 500);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_api_sources');
    }
};
