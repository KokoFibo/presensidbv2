<?php

use App\Actions\AttendanceTokenIssuer;
use App\Models\PayrollApiSource;
use App\Models\User;
use Database\Seeders\PayrollApiSourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'services.presensi_internal.token' => 'service-token',
        'services.attendance_api.secret' => 'attendance-secret',
    ]);
});

test('payroll source seeder defines the four canonical tenant codes', function () {
    $this->seed(PayrollApiSourceSeeder::class);

    expect(PayrollApiSource::query()->orderBy('payroll_company_code')->pluck('payroll_company_code')->all())
        ->toBe(['baiv2', 'factoryv2', 'officev2', 'stiv2']);
});

test('factory can assign workflow role and the tenant token carries role and outsource', function () {
    PayrollApiSource::query()->create([
        'id' => '11111111-1111-4111-8111-111111111111',
        'payroll_company_code' => 'factoryv2',
        'display_name' => 'Factory V2',
        'base_url' => 'https://factoryv2.test',
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'db_code' => 'factoryv2',
        'nip' => 7001,
        'role' => 1,
        'outsource' => 0,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/users/workflow-role', [
            'db_code' => 'factoryv2',
            'nip' => 7001,
            'role' => 4,
        ])
        ->assertOk()
        ->assertJsonPath('role', 4);

    $token = app(AttendanceTokenIssuer::class)->issue($user->refresh())['token'];
    [$encoded] = explode('.', $token, 2);
    $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
    $claims = json_decode(base64_decode(strtr($encoded, '-_', '+/'), true), true);

    expect($claims['db_code'])->toBe('factoryv2')
        ->and($claims['role'])->toBe(4)
        ->and($claims['outsource'])->toBe(0);
});
