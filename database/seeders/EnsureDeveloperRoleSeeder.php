<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class EnsureDeveloperRoleSeeder extends Seeder
{
    public const EMAIL = 'developer@gmail.com';

    public function run(): void
    {
        User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [self::EMAIL])
            ->update(['role' => 8]);
    }
}
