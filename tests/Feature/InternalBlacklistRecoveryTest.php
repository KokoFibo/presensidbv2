<?php

use App\Models\PayrollApiSource;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['services.presensi_internal.token' => 'service-token']);
});

function blacklistRecoveryPayload(array $overrides = []): array
{
    return [
        'operation_id' => 'recovery-operation-1',
        'db_code' => 'factory',
        'nip' => 1101,
        'name' => 'Recovered Employee',
        'email' => 'recovered.employee@example.com',
        'company_name' => 'Factory',
        'role' => 3,
        'language' => 'Id',
        'outsource' => 0,
        ...$overrides,
    ];
}

test('blacklisted employee recreation creates a new account without sending credentials', function () {
    Mail::fake();
    Notification::fake();

    $response = $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/recreate-blacklisted', blacklistRecoveryPayload())
        ->assertOk()
        ->assertJsonPath('email', 'recovered.employee@example.com')
        ->assertJsonPath('resolved_nip', 1101)
        ->assertJsonPath('idempotent', false)
        ->assertJsonPath('email_sent', false)
        ->assertJsonPath('password_reset_required', true);

    expect($response->json())->not->toHaveKey('password');

    $user = User::query()
        ->where('db_code', 'factory')
        ->where('email', 'recovered.employee@example.com')
        ->firstOrFail();

    expect($user->nip)->toBe(1101)
        ->and($user->role)->toBe(3)
        ->and($user->is_active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->password)->not->toBe('')
        ->and($user->provisioning_operation_id)->toBe('recovery-operation-1');
    Mail::assertNothingSent();
    Notification::assertNothingSent();
});

test('blacklist recovery retry is idempotent and preserves the generated password', function () {
    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/recreate-blacklisted', blacklistRecoveryPayload())
        ->assertOk();
    $user = User::query()->where('email', 'recovered.employee@example.com')->firstOrFail();
    $originalPasswordHash = $user->password;

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/recreate-blacklisted', blacklistRecoveryPayload())
        ->assertOk()
        ->assertJsonPath('user_id', $user->id)
        ->assertJsonPath('idempotent', true);

    expect(User::query()->where('email', 'recovered.employee@example.com')->count())->toBe(1)
        ->and($user->refresh()->password)->toBe($originalPasswordHash);
});

test('blacklist recovery rejects an email that is still used by another account', function () {
    User::factory()->create(['email' => 'recovered.employee@example.com']);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/recreate-blacklisted', blacklistRecoveryPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(User::query()->where('email', 'recovered.employee@example.com')->count())->toBe(1);
});

test('blacklist recovery assigns a new nip when the original nip is occupied', function () {
    User::factory()->create([
        'db_code' => 'factory',
        'nip' => 1101,
        'email' => 'nip.owner@example.com',
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/recreate-blacklisted', blacklistRecoveryPayload())
        ->assertOk()
        ->assertJsonPath('resolved_nip', 1102);

    expect(User::query()->where('email', 'recovered.employee@example.com')->value('nip'))->toBe(1102);
});

test('recreated blacklisted account can set a password through forgot password and log in', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    config(['services.attendance_api.secret' => 'attendance-secret']);
    Notification::fake();

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/employees/recreate-blacklisted', blacklistRecoveryPayload())
        ->assertOk();
    $user = User::query()->where('email', 'recovered.employee@example.com')->firstOrFail();

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'recovered.employee@example.com',
    ])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
    $token = Password::broker()->createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'recovered.employee@example.com',
        'password' => 'NewPrivatePassword!123',
        'password_confirmation' => 'NewPrivatePassword!123',
    ])->assertOk();

    $user->refresh();

    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('NewPrivatePassword!123', $user->password))->toBeTrue();

    PayrollApiSource::query()->create([
        'id' => '11111111-1111-4111-8111-111111111111',
        'tenant_code' => 'factory',
        'display_name' => 'Factory',
        'base_url' => 'https://payroll-factory.test',
        'is_active' => true,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'recovered.employee@example.com',
        'password' => 'NewPrivatePassword!123',
    ])->assertOk()
        ->assertJsonPath('must_change_password', false);
});

test('blacklist recovery endpoint requires the presensi service token', function () {
    $this->postJson('/api/v1/internal/employees/recreate-blacklisted', blacklistRecoveryPayload())
        ->assertUnauthorized();
});
