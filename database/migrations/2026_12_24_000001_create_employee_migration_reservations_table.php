<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_migration_reservations', function (Blueprint $table): void {
            $table->id();
            $table->string('operation_id', 64)->unique();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('source_db_code', 50);
            $table->string('target_db_code', 50);
            $table->unsignedBigInteger('source_nip');
            $table->unsignedBigInteger('target_nip')->nullable();
            $table->string('target_reservation_key', 120)->nullable()->unique();
            $table->char('snapshot_hash', 64);
            $table->char('committed_hash', 64)->nullable();
            $table->json('previous_payload');
            $table->json('target_payload');
            $table->string('status', 32)->default('prepared')->index();
            $table->timestamp('committed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('rolled_back_at')->nullable();
            $table->timestamps();

            $table->index(['target_db_code', 'target_nip']);
            $table->index(['source_db_code', 'source_nip']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_migration_reservations');
    }
};
