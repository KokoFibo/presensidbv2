<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
    }
};
