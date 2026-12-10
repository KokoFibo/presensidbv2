<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('presensi profile api returns and updates the authenticated user', function () {
    $user = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'old@example.com',
        'db_code' => 'factory',
    ]);
    Sanctum::actingAs($user);

    $this->getJson('/api/profile')
        ->assertOk()
        ->assertJsonPath('user.email', 'old@example.com')
        ->assertJsonPath('user.initials', 'ON');

    $this->patchJson('/api/profile', [
        'name' => 'Employee Name',
        'email' => 'employee@example.com',
    ])
        ->assertOk()
        ->assertJsonPath('user.name', 'Employee Name')
        ->assertJsonPath('user.email', 'employee@example.com');

    expect($user->refresh())
        ->name->toBe('Employee Name')
        ->email->toBe('employee@example.com')
        ->email_verified_at->toBeNull();
});

test('profile email must remain globally unique', function () {
    User::factory()->create(['email' => 'used@example.com']);
    $user = User::factory()->create(['email' => 'employee@example.com']);
    Sanctum::actingAs($user);

    $this->patchJson('/api/profile', [
        'name' => $user->name,
        'email' => 'used@example.com',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect($user->refresh()->email)->toBe('employee@example.com');
});

test('changing password revokes other tokens but keeps the current session', function () {
    $user = User::factory()->create(['password' => 'Current-password-123!']);
    $currentToken = $user->createToken('current');
    $otherToken = $user->createToken('other');

    $this->withToken($currentToken->plainTextToken)
        ->putJson('/api/profile/password', [
            'current_password' => 'Current-password-123!',
            'password' => 'Replacement-password-456!',
            'password_confirmation' => 'Replacement-password-456!',
        ])
        ->assertOk();

    $this->assertModelExists($currentToken->accessToken);
    $this->assertModelMissing($otherToken->accessToken);
    expect(password_verify('Replacement-password-456!', $user->refresh()->password))->toBeTrue();
});
