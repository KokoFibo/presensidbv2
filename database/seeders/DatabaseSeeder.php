<?php

namespace Database\Seeders;

use App\Actions\EnsureBootstrapAdminUser;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PayrollApiSourceSeeder::class);
        app(EnsureBootstrapAdminUser::class)->ensure();
        $this->call(EnsureDeveloperRoleSeeder::class);
    }
}
