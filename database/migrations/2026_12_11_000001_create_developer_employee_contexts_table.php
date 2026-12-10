<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('company_name')->nullable()->change();
            $table->string('db_code')->nullable()->change();
            $table->unsignedBigInteger('nip')->nullable()->change();
        });

        Schema::create('developer_employee_contexts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('token_id')
                ->unique()
                ->constrained('personal_access_tokens')
                ->cascadeOnDelete();
            $table->foreignId('developer_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('employee_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_employee_contexts');

        DB::table('users')
            ->whereNull('company_name')
            ->update(['company_name' => 'Developer']);
        DB::table('users')
            ->whereNull('db_code')
            ->update(['db_code' => 'developer']);
        DB::table('users')
            ->whereNull('nip')
            ->update(['nip' => 0]);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('company_name')->nullable(false)->change();
            $table->string('db_code')->nullable(false)->change();
            $table->unsignedBigInteger('nip')->nullable(false)->change();
        });
    }
};
