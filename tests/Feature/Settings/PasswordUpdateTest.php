<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('password can be updated', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user)
        ->put(route('password.update-current'), [
            'current_password' => 'password',
            'password' => 'Strong-password-123!',
            'password_confirmation' => 'Strong-password-123!',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Hash::check('Strong-password-123!', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user)
        ->put(route('password.update-current'), [
            'current_password' => 'wrong-password',
            'password' => 'Strong-password-123!',
            'password_confirmation' => 'Strong-password-123!',
        ])
        ->assertSessionHasErrors('current_password');
});
