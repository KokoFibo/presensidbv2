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
});

test('login by email alone resolves attendance source and can refresh it', function () {
    PayrollApiSource::query()->create([
        'id' => '11111111-1111-4111-8111-111111111111',
        'payroll_company_code' => 'factory',
        'display_name' => 'Factory',
        'base_url' => 'https://payroll-factory.test',
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'email' => 'employee@example.com',
        'password' => 'Employee-password-123!',
        'db_code' => 'factory',
        'nip' => 7001,
        'role' => 3,
        'must_change_password' => false,
        'is_active' => true,
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Employee-password-123!',
    ])->assertOk()
        ->assertJsonPath('user.db_code', 'factory')
        ->assertJsonPath('attendance.url', 'https://payroll-factory.test/api/v1/presensi/11111111-1111-4111-8111-111111111111/attendance');

    $token = $login->json('token');
    $attendanceToken = $login->json('attendance.token');

    expect($attendanceToken)->toBeString()->toContain('.');

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.nip', 7001);

    $this->withToken($token)
        ->postJson('/api/v1/auth/attendance-session')
        ->assertOk()
        ->assertJsonPath('attendance.url', 'https://payroll-factory.test/api/v1/presensi/11111111-1111-4111-8111-111111111111/attendance');
});

test('presensi api only exposes cors headers to configured origins', function () {
    config(['cors.allowed_origins' => ['http://localhost:5174']]);

    $allowed = $this->call('OPTIONS', '/api/v1/auth/login', server: [
        'HTTP_ORIGIN' => 'http://localhost:5174',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'Content-Type',
    ]);
    $denied = $this->call('OPTIONS', '/api/v1/auth/login', server: [
        'HTTP_ORIGIN' => 'https://attacker.example',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
    ]);

    $allowed
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5174');
    expect($denied->headers->get('Access-Control-Allow-Origin'))
        ->not->toBe('https://attacker.example');
});
