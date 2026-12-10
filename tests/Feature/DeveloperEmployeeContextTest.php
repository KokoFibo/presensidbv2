<?php

use App\Models\PayrollApiSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.attendance_api.secret' => 'attendance-secret',
        'services.attendance_api.ttl_minutes' => 10,
    ]);

    PayrollApiSource::query()->create([
        'id' => '11111111-1111-4111-8111-111111111111',
        'payroll_company_code' => 'factory',
        'display_name' => 'Factory',
        'base_url' => 'https://payroll-factory.test',
        'is_active' => true,
    ]);
});

test('developer can log in without company or nip and select an employee context', function () {
    $developer = User::factory()->create([
        'name' => 'Developer Account',
        'email' => 'developer@example.com',
        'password' => 'Developer-password-123!',
        'company_name' => null,
        'db_code' => null,
        'nip' => null,
        'role' => 8,
    ]);
    $employee = User::factory()->create([
        'name' => 'Factory Employee',
        'email' => 'employee@example.com',
        'company_name' => 'Factory',
        'db_code' => 'factory',
        'nip' => 7001,
        'role' => 3,
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $developer->email,
        'password' => 'Developer-password-123!',
    ])->assertOk()
        ->assertJsonPath('user.db_code', null)
        ->assertJsonPath('user.nip', null)
        ->assertJsonPath('requires_employee_context', true)
        ->assertJsonPath('attendance', null);

    $token = $login->json('token');

    $this->withToken($token)
        ->getJson('/api/v1/developer/companies')
        ->assertOk()
        ->assertJsonPath('companies.0.db_code', 'factory');

    $this->withToken($token)
        ->getJson('/api/v1/developer/employees?db_code=factory&q=7001')
        ->assertOk()
        ->assertJsonPath('employees.0.id', $employee->id)
        ->assertJsonPath('employees.0.nip', 7001);

    $this->withToken($token)
        ->postJson('/api/v1/developer/employee-context', [
            'db_code' => 'factory',
            'nip' => 7001,
        ])
        ->assertOk()
        ->assertJsonPath('user.id', $employee->id)
        ->assertJsonPath('developer_context.developer.id', $developer->id)
        ->assertJsonPath('developer_context.employee.nip', 7001)
        ->assertJsonPath('requires_employee_context', false)
        ->assertJsonPath(
            'attendance.url',
            'https://payroll-factory.test/api/v1/presensi/11111111-1111-4111-8111-111111111111/attendance',
        );

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.id', $employee->id)
        ->assertJsonPath('developer_context.employee.nip', 7001);

    $this->withToken($token)
        ->postJson('/api/v1/auth/attendance-session')
        ->assertOk()
        ->assertJsonPath(
            'attendance.url',
            'https://payroll-factory.test/api/v1/presensi/11111111-1111-4111-8111-111111111111/attendance',
        );

    $this->withToken($token)
        ->patchJson('/api/profile', [
            'name' => 'Changed by Developer',
            'email' => $employee->email,
        ])
        ->assertForbidden();

    expect($employee->refresh()->name)->toBe('Factory Employee');

    $this->withToken($token)
        ->deleteJson('/api/v1/developer/employee-context')
        ->assertOk()
        ->assertJsonPath('user.id', $developer->id)
        ->assertJsonPath('requires_employee_context', true)
        ->assertJsonPath('attendance', null);
});

test('employee context is isolated to the developer token that selected it', function () {
    $developer = User::factory()->create([
        'email' => 'developer@example.com',
        'password' => 'Developer-password-123!',
        'role' => 8,
    ]);
    $employee = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 7002,
        'role' => 3,
    ]);
    $first = $developer->createToken('first', ['api'])->plainTextToken;
    $second = $developer->createToken('second', ['api'])->plainTextToken;

    $this->withToken($first)
        ->postJson('/api/v1/developer/employee-context', [
            'db_code' => 'factory',
            'nip' => 7002,
        ])
        ->assertOk();

    $this->withToken($first)
        ->getJson('/api/v1/auth/me')
        ->assertJsonPath('user.id', $employee->id);

    $this->app['auth']->forgetGuards();

    $this->withToken($second)
        ->getJson('/api/v1/auth/me')
        ->assertJsonPath('user.id', $developer->id)
        ->assertJsonPath('requires_employee_context', true);
});

test('developer can switch db_code and nip without clearing the current context first', function () {
    PayrollApiSource::query()->create([
        'id' => '22222222-2222-4222-8222-222222222222',
        'payroll_company_code' => 'office',
        'display_name' => 'Office',
        'base_url' => 'https://payroll-office.test',
        'is_active' => true,
    ]);
    $developer = User::factory()->create([
        'email' => 'switcher@example.com',
        'role' => 8,
    ]);
    $firstEmployee = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 7101,
        'role' => 3,
    ]);
    $secondEmployee = User::factory()->create([
        'db_code' => 'office',
        'nip' => 7102,
        'role' => 3,
    ]);
    $token = $developer->createToken('switcher', ['api'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/developer/employee-context', [
            'db_code' => 'factory',
            'nip' => 7101,
        ])
        ->assertOk()
        ->assertJsonPath('user.id', $firstEmployee->id);

    $this->withToken($token)
        ->postJson('/api/v1/developer/employee-context', [
            'db_code' => 'office',
            'nip' => 7102,
        ])
        ->assertOk()
        ->assertJsonPath('user.id', $secondEmployee->id)
        ->assertJsonPath('developer_context.employee.db_code', 'office')
        ->assertJsonPath(
            'attendance.url',
            'https://payroll-office.test/api/v1/presensi/22222222-2222-4222-8222-222222222222/attendance',
        );

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.id', $secondEmployee->id)
        ->assertJsonPath('developer_context.employee.nip', 7102);

    $this->assertDatabaseCount('developer_employee_contexts', 1);
    $this->assertDatabaseHas('developer_employee_contexts', [
        'developer_user_id' => $developer->id,
        'employee_user_id' => $secondEmployee->id,
    ]);
});

test('non-developer cannot list or select employee contexts', function () {
    $employee = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 7003,
        'role' => 3,
    ]);
    $token = $employee->createToken('employee', ['api'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/developer/companies')
        ->assertForbidden();

    $this->withToken($token)
        ->postJson('/api/v1/developer/employee-context', [
            'db_code' => 'factory',
            'nip' => 7003,
        ])
        ->assertForbidden();
});
