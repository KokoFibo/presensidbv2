<?php

use App\Models\DeveloperEmployeeContext;
use App\Models\PayrollApiSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.presensi_migration.token' => 'migration-token']);

    foreach (['factoryv2', 'officev2'] as $tenantCode) {
        PayrollApiSource::query()->create([
            'tenant_code' => $tenantCode,
            'display_name' => $tenantCode,
            'base_url' => "https://{$tenantCode}.test",
            'is_active' => true,
        ]);
    }
});

function migrationPayload(array $overrides = []): array
{
    return [
        'operation_id' => 'migration-1',
        'source_db_code' => 'factoryv2',
        'target_db_code' => 'officev2',
        'source_nip' => 1001,
        'target_nip' => 2001,
        'email' => 'employee@example.com',
        'name' => 'Employee Baru',
        'company_name' => 'PT Tujuan',
        'outsource' => 0,
        ...$overrides,
    ];
}

test('prepare and commit move the same user to a new tenant and nip', function () {
    $user = User::factory()->create([
        'name' => 'Employee Lama',
        'email' => 'employee@example.com',
        'password' => 'Password-lama-123!',
        'db_code' => 'factoryv2',
        'nip' => 1001,
        'company_name' => 'PT Asal',
        'role' => 1,
        'is_active' => true,
    ]);
    $originalPassword = $user->password;
    $token = $user->createToken('presensi-client')->accessToken;
    DB::table('sessions')->insert([
        'id' => 'session-migration',
        'user_id' => $user->id,
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/prepare', migrationPayload())
        ->assertOk()
        ->assertJsonPath('status', 'prepared')
        ->assertJsonPath('user_id', $user->id);

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/commit', ['operation_id' => 'migration-1'])
        ->assertOk()
        ->assertJsonPath('status', 'committed');

    $user->refresh();

    expect($user->id)->toBe($user->id)
        ->and($user->db_code)->toBe('officev2')
        ->and($user->nip)->toBe(2001)
        ->and($user->name)->toBe('Employee Baru')
        ->and($user->company_name)->toBe('PT Tujuan')
        ->and($user->role)->toBe(User::ROLE_EMPLOYEE)
        ->and($user->password)->toBe($originalPassword)
        ->and(Hash::check('Password-lama-123!', $user->password))->toBeTrue();
    $this->assertModelMissing($token);
    $this->assertDatabaseMissing('sessions', ['id' => 'session-migration']);

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/commit', ['operation_id' => 'migration-1'])
        ->assertOk()
        ->assertJsonPath('idempotent', true);
});

test('supervisor account and occupied target nip block migration', function () {
    User::factory()->create([
        'email' => 'employee@example.com',
        'db_code' => 'factoryv2',
        'nip' => 1001,
        'role' => User::ROLE_SUPERVISOR,
    ]);
    User::factory()->create([
        'email' => 'other@example.com',
        'db_code' => 'officev2',
        'nip' => 2001,
        'role' => User::ROLE_EMPLOYEE,
    ]);

    $response = $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/prepare', migrationPayload())
        ->assertUnprocessable();

    expect($response->json('errors.migration.0'))
        ->toContain('role supervisor')
        ->and($response->json('errors.migration.0'))
        ->toContain('NIP tujuan');
});

test('rollback restores the original tenant and nip when nothing changed', function () {
    $user = User::factory()->create([
        'name' => 'Employee Lama',
        'email' => 'employee@example.com',
        'db_code' => 'factoryv2',
        'nip' => 1001,
        'company_name' => 'PT Asal',
        'role' => 1,
        'is_active' => true,
    ]);

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/prepare', migrationPayload())
        ->assertOk();
    $commit = $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/commit', ['operation_id' => 'migration-1'])
        ->assertOk();

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/rollback', [
            'operation_id' => 'migration-1',
            'expected_committed_hash' => $commit->json('committed_hash'),
        ])
        ->assertOk()
        ->assertJsonPath('status', 'rolled_back');

    expect($user->refresh())
        ->db_code->toBe('factoryv2')
        ->nip->toBe(1001)
        ->company_name->toBe('PT Asal');
});

test('rollback is rejected after the presensi account changes', function () {
    $user = User::factory()->create([
        'email' => 'employee@example.com',
        'db_code' => 'factoryv2',
        'nip' => 1001,
        'role' => 1,
        'is_active' => true,
    ]);

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/prepare', migrationPayload())
        ->assertOk();
    $commit = $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/commit', ['operation_id' => 'migration-1'])
        ->assertOk();

    $user->refresh()->update(['name' => 'Diubah Setelah Migrasi']);

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/rollback', [
            'operation_id' => 'migration-1',
            'expected_committed_hash' => $commit->json('committed_hash'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('user');

    expect($user->refresh()->db_code)->toBe('officev2');
});

test('cancel releases a prepared reservation but not a committed migration', function () {
    $user = User::factory()->create([
        'email' => 'employee@example.com',
        'db_code' => 'factoryv2',
        'nip' => 1001,
        'role' => 1,
        'is_active' => true,
    ]);

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/prepare', migrationPayload())
        ->assertOk();
    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/cancel', ['operation_id' => 'migration-1'])
        ->assertOk()
        ->assertJsonPath('status', 'cancelled');

    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/prepare', migrationPayload(['operation_id' => 'migration-2']))
        ->assertOk();
    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/commit', ['operation_id' => 'migration-2'])
        ->assertOk();
    $this->withHeader('X-Presensi-Migration-Token', 'migration-token')
        ->postJson('/api/v1/internal/employee-migrations/cancel', ['operation_id' => 'migration-2'])
        ->assertUnprocessable();

    expect(DeveloperEmployeeContext::query()->count())->toBe(0);
});
