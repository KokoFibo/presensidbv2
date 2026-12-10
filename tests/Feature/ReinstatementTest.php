<?php

use App\Actions\ReinstateUserMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.presensi_internal.token' => 'service-token',
        'services.presensi.login_url' => 'https://presensi.test/login',
    ]);
});

function reinstatePayload(array $overrides = []): array
{
    return [
        'operation_id' => 'operation-1',
        'db_code' => 'factory',
        'name' => 'Employee One',
        'old_email' => null,
        'new_email' => 'employee@example.com',
        'company_name' => 'Factory',
        'nip' => 1001,
        'role' => 3,
        'language' => 'Id',
        'outsource' => 0,
        ...$overrides,
    ];
}

test('reinstate creates a new user and sends a temporary password', function () {
    Mail::fake();

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/reinstatements', reinstatePayload())
        ->assertOk()
        ->assertJsonPath('mode', 'created')
        ->assertJsonPath('resolved_nip', 1001)
        ->assertJsonPath('email_sent', true);

    $user = User::query()->where('db_code', 'factory')->where('email', 'employee@example.com')->firstOrFail();

    expect($user->nip)->toBe(1001)
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->is_active)->toBeTrue();
    Mail::assertSent(ReinstateUserMail::class);
});

test('reinstate updates the existing user when email is unchanged', function () {
    Mail::fake();
    $user = User::factory()->create([
        'db_code' => 'factory',
        'email' => 'employee@example.com',
        'name' => 'Old Name',
        'nip' => 1001,
    ]);
    $token = $user->createToken('old-token')->accessToken;

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/reinstatements', reinstatePayload())
        ->assertOk()
        ->assertJsonPath('mode', 'updated')
        ->assertJsonPath('user_id', $user->id);

    $user->refresh();

    expect($user->name)->toBe('Employee One')
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->is_active)->toBeTrue();
    $this->assertModelMissing($token);
});

test('reinstate restores a soft deleted account before its purge deadline', function () {
    Mail::fake();
    $user = User::factory()->create([
        'db_code' => 'factory',
        'email' => 'employee@example.com',
        'nip' => 1001,
        'is_active' => false,
    ]);
    $user->forceFill([
        'deletion_operation_id' => 'old-deletion',
        'purge_after_at' => now()->addHours(3),
    ])->save();
    $user->delete();

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/reinstatements', reinstatePayload())
        ->assertOk()
        ->assertJsonPath('mode', 'updated');

    $restored = User::query()->findOrFail($user->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->deletion_operation_id)->toBeNull()
        ->and($restored->purge_after_at)->toBeNull();
});

test('reinstate assigns a new nip when the old nip belongs to another user', function () {
    Mail::fake();
    User::factory()->create([
        'db_code' => 'factory',
        'email' => 'nip-owner@example.com',
        'nip' => 1001,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/reinstatements', reinstatePayload())
        ->assertOk()
        ->assertJsonPath('resolved_nip', 1002);

    $this->assertDatabaseHas('users', [
        'db_code' => 'factory',
        'email' => 'employee@example.com',
        'nip' => 1002,
    ]);
});

test('reinstate permanently replaces the old user when email changes', function () {
    Mail::fake();
    $oldUser = User::factory()->create([
        'db_code' => 'factory',
        'email' => 'old@example.com',
        'nip' => 1001,
    ]);
    $oldToken = $oldUser->createToken('old-token')->accessToken;

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/reinstatements', reinstatePayload([
            'old_email' => 'old@example.com',
            'new_email' => 'new@example.com',
        ]))
        ->assertOk()
        ->assertJsonPath('mode', 'replaced');

    $this->assertModelMissing($oldUser);
    $this->assertModelMissing($oldToken);
    $this->assertDatabaseHas('users', [
        'db_code' => 'factory',
        'email' => 'new@example.com',
        'nip' => 1001,
    ]);
});

test('reinstate rollback preserves the old user when email delivery fails', function () {
    config(['mail.default' => 'missing-mailer']);
    $oldUser = User::factory()->create([
        'db_code' => 'factory',
        'email' => 'old@example.com',
        'nip' => 1001,
    ]);
    $oldToken = $oldUser->createToken('old-token')->accessToken;

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/reinstatements', reinstatePayload([
            'old_email' => 'old@example.com',
            'new_email' => 'new@example.com',
        ]))
        ->assertUnprocessable()
        ->assertJsonPath('rolled_back', true);

    $this->assertDatabaseHas('users', [
        'id' => $oldUser->id,
        'db_code' => 'factory',
        'email' => 'old@example.com',
        'nip' => 1001,
    ]);
    $this->assertDatabaseMissing('users', [
        'db_code' => 'factory',
        'email' => 'new@example.com',
    ]);
    $this->assertDatabaseHas('personal_access_tokens', ['id' => $oldToken->id]);
});

test('reinstate rejects an email owned by a user in another db code', function () {
    Mail::fake();
    User::factory()->create([
        'db_code' => 'office',
        'email' => 'employee@example.com',
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/reinstatements', reinstatePayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('new_email');

    $this->assertDatabaseMissing('users', [
        'db_code' => 'factory',
        'email' => 'employee@example.com',
    ]);
    Mail::assertNothingSent();
});
