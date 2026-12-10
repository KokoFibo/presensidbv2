<?php

use App\Models\User;
use Database\Seeders\EnsureDeveloperRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('developer role seeder promotes kokonacci account to developer', function () {
    $user = User::factory()->create([
        'email' => 'kokonacci@gmail.com',
        'role' => 1,
    ]);

    $this->seed(EnsureDeveloperRoleSeeder::class);

    expect($user->refresh()->role)->toBe(8);
});
