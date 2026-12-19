<?php

use App\Actions\PurgeDeletedUsers;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.presensi_internal.token' => 'service-token']);
});

test('resignation permanently deletes the account and revokes access', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 08:00:00'));
    $user = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 1001,
        'email' => 'employee@example.com',
        'role' => 1,
    ]);
    $token = $user->createToken('presensi-client')->accessToken;
    DB::table('sessions')->insert([
        'id' => 'session-1',
        'user_id' => $user->id,
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/deactivate', [
            'operation_id' => 'operation-1',
            'tenant_code' => 'factory',
            'db_code' => 'factory',
            'nip' => 1001,
            'email' => 'employee@example.com',
            'old_email' => 'employee@example.com',
            'status' => 'resigned',
            'date' => '2026-12-08',
        ])
        ->assertOk()
        ->assertJsonPath('user_found', true)
        ->assertJsonPath('deleted', true);

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertModelMissing($token);
    $this->assertDatabaseMissing('sessions', ['id' => 'session-1']);
});

test('blacklist updates the email before permanently deleting the account', function () {
    $user = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 1002,
        'email' => 'old@example.com',
        'role' => 3,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/deactivate', [
            'operation_id' => 'operation-2',
            'db_code' => 'factory',
            'nip' => 1002,
            'email' => 'new@example.com',
            'old_email' => 'old@example.com',
            'status' => 'blacklist',
        ])
        ->assertOk()
        ->assertJsonPath('email', 'new@example.com')
        ->assertJsonPath('original_email', 'old@example.com')
        ->assertJsonPath('role', 3)
        ->assertJsonPath('deleted', true);

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('legacy restore status endpoint is no longer available', function () {
    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/restore-status', [
            'operation_id' => 'operation-3',
            'db_code' => 'factory',
            'nip' => 1003,
            'email' => 'employee@example.com',
            'status_karyawan' => 'PKWTT',
        ])
        ->assertNotFound();
});

test('employment lifecycle only changes an account in the same db code', function () {
    $user = User::factory()->create([
        'db_code' => 'office',
        'nip' => 1004,
        'email' => 'shared@example.com',
        'role' => 1,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/deactivate', [
            'operation_id' => 'operation-4',
            'db_code' => 'factory',
            'nip' => 1004,
            'email' => 'shared@example.com',
            'status' => 'resigned',
        ])
        ->assertOk()
        ->assertJsonPath('user_found', false);

    expect($user->refresh()->is_active)->toBeTrue();
});

test('active employee email changes are synchronized and revoke old authentication data', function () {
    $user = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 1005,
        'email' => 'old@example.com',
        'email_verified_at' => now(),
        'role' => 1,
    ]);
    $token = $user->createToken('presensi-client')->accessToken;

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/update-email', [
            'operation_id' => 'operation-5',
            'db_code' => 'factory',
            'nip' => 1005,
            'old_email' => 'old@example.com',
            'new_email' => 'new@example.com',
        ])
        ->assertOk()
        ->assertJsonPath('email', 'new@example.com');

    expect($user->refresh())
        ->email->toBe('new@example.com')
        ->email_verified_at->toBeNull();
    $this->assertModelMissing($token);
});

test('email synchronization rejects an email owned by another account', function () {
    User::factory()->create(['email' => 'used@example.com', 'role' => 1]);
    $user = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 1006,
        'email' => 'old@example.com',
        'role' => 1,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/update-email', [
            'operation_id' => 'operation-6',
            'db_code' => 'factory',
            'nip' => 1006,
            'old_email' => 'old@example.com',
            'new_email' => 'used@example.com',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect($user->refresh()->email)->toBe('old@example.com');
});

test('developer accounts are protected from employment lifecycle deletion', function () {
    $user = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 1007,
        'email' => 'developer@example.com',
        'role' => 8,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/deactivate', [
            'operation_id' => 'operation-7',
            'db_code' => 'factory',
            'nip' => 1007,
            'email' => 'developer@example.com',
            'status' => 'resigned',
        ])
        ->assertOk()
        ->assertJsonPath('user_found', false);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 8]);
});

test('expired soft-deleted accounts are purged permanently', function () {
    $expired = User::factory()->create(['email' => 'expired@example.com']);
    $future = User::factory()->create(['email' => 'future@example.com']);
    $expired->forceFill(['purge_after_at' => now()->subMinute()])->save();
    $future->forceFill(['purge_after_at' => now()->addHour()])->save();
    $expired->delete();
    $future->delete();

    $purged = app(PurgeDeletedUsers::class)->handle();

    expect($purged)->toBe(1);
    $this->assertDatabaseMissing('users', ['id' => $expired->id]);
    $this->assertDatabaseHas('users', ['id' => $future->id]);
});
