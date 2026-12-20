<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function adminDeveloper(): User
{
    return User::factory()->create([
        'role' => 8,
        'is_active' => true,
    ]);
}

test('developer can create a user from the users page', function () {
    $developer = adminDeveloper();

    $this->actingAs($developer)
        ->post(route('users.store'), [
            'name' => 'User Baru',
            'email' => 'USER.BARU@example.com',
            'password' => 'Strong-password-123!',
            'password_confirmation' => 'Strong-password-123!',
            'company_name' => 'Yifang Factory',
            'db_code' => 'FACTORYV2',
            'nip' => 98765,
            'role' => 1,
            'language' => 'Id',
            'outsource' => 0,
            'is_active' => true,
            'must_change_password' => true,
        ])
        ->assertRedirect();

    $user = User::query()->where('email', 'user.baru@example.com')->firstOrFail();

    expect($user->db_code)->toBe('factoryv2')
        ->and($user->role)->toBe(1)
        ->and($user->is_active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and(Hash::check('Strong-password-123!', $user->password))->toBeTrue();
});

test('developer can update a user without replacing the password', function () {
    $developer = adminDeveloper();
    $user = User::factory()->create([
        'role' => 1,
        'password' => 'Old-password-123!',
        'is_active' => true,
    ]);

    $this->actingAs($developer)
        ->put(route('users.update', $user), [
            'name' => 'Nama Diperbarui',
            'email' => 'updated@example.com',
            'password' => '',
            'password_confirmation' => '',
            'company_name' => 'Yifang Office',
            'db_code' => 'officev2',
            'nip' => 12345,
            'role' => 3,
            'language' => 'En',
            'outsource' => 1,
            'is_active' => true,
            'must_change_password' => false,
        ])
        ->assertRedirect();

    $user->refresh();

    expect($user->name)->toBe('Nama Diperbarui')
        ->and($user->email)->toBe('updated@example.com')
        ->and($user->role)->toBe(3)
        ->and($user->outsource)->toBe(1)
        ->and(Hash::check('Old-password-123!', $user->password))->toBeTrue();
});

test('developer can delete another user but not the active account', function () {
    $developer = adminDeveloper();
    $user = User::factory()->create(['role' => 1]);

    $this->actingAs($developer)
        ->delete(route('users.destroy', $user))
        ->assertRedirect();

    $this->assertDatabaseMissing('users', ['id' => $user->id]);

    $this->actingAs($developer)
        ->delete(route('users.destroy', $developer))
        ->assertUnprocessable();

    $this->assertDatabaseHas('users', ['id' => $developer->id]);
});

test('unsupported role values are rejected', function () {
    $developer = adminDeveloper();

    $this->actingAs($developer)
        ->post(route('users.store'), [
            'name' => 'Administrator Lama',
            'email' => 'legacy-admin@example.com',
            'password' => 'Strong-password-123!',
            'password_confirmation' => 'Strong-password-123!',
            'company_name' => 'Yifang Factory',
            'db_code' => 'factoryv2',
            'nip' => 54321,
            'role' => 5,
            'language' => 'Id',
            'outsource' => 0,
            'is_active' => true,
            'must_change_password' => true,
        ])
        ->assertSessionHasErrors('role');

    $this->assertDatabaseMissing('users', ['email' => 'legacy-admin@example.com']);
});
