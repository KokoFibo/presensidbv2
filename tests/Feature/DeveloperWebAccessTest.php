<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('non developer roles cannot log in to the web console', function (int $role) {
    $user = User::factory()->create([
        'role' => $role,
        'password' => 'Temporary-password-123!',
        'is_active' => true,
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'Temporary-password-123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
})->with([1, 3, 4, 7]);

test('developer can log in and access the web console', function () {
    $developer = User::factory()->create([
        'role' => 8,
        'password' => 'Developer-password-123!',
        'is_active' => true,
    ]);

    $this->post('/login', [
        'email' => $developer->email,
        'password' => 'Developer-password-123!',
    ])->assertRedirect('/dashboard');

    $this->get('/dashboard')->assertOk();
    $this->get('/users')->assertOk();
});

test('non developer session cannot access developer pages', function () {
    $employee = User::factory()->create(['role' => 1, 'is_active' => true]);

    $this->actingAs($employee)->get('/dashboard')->assertForbidden();
    $this->actingAs($employee)->get('/users')->assertForbidden();
    $this->actingAs($employee)->get('/settings/profile')->assertForbidden();
});
