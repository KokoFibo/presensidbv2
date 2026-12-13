<?php

use App\Actions\LegacyUsersDatabaseImporter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('database import maps all tenants and preserves password hashes', function () {
    config([
        'database.connections.presensidb' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ],
        'services.bootstrap_admin.name' => 'Bootstrap Developer',
        'services.bootstrap_admin.email' => 'developer@example.com',
        'services.bootstrap_admin.password' => 'Developer-password-123!',
        'services.bootstrap_admin.nip' => 9999,
        'services.bootstrap_admin.company_name' => 'Developer',
        'services.bootstrap_admin.db_code' => 'developer',
    ]);
    Schema::connection('presensidb')->create('users', function ($table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->nullable();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->string('company_name')->nullable();
        $table->string('db_code');
        $table->unsignedBigInteger('id_karyawan');
        $table->integer('role');
        $table->string('language')->default('Id');
        $table->integer('outsource');
        $table->boolean('must_change_password')->default(false);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
    $password = Hash::make('preserved-password');
    $now = now();

    foreach ([
        ['payroll', 1001, 0, 5],
        ['salary', 1002, 1, 4],
        ['sti', 1003, 0, 3],
        ['bai', 1004, 1, 1],
    ] as [$dbCode, $nip, $outsource, $role]) {
        DB::connection('presensidb')->table('users')->insert([
            'name' => 'User '.$dbCode,
            'email' => $dbCode.'@example.com',
            'email_verified_at' => $now,
            'password' => $password,
            'company_name' => ucfirst($dbCode),
            'db_code' => $dbCode,
            'id_karyawan' => $nip,
            'role' => $role,
            'language' => 'Id',
            'outsource' => $outsource,
            'must_change_password' => false,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $result = app(LegacyUsersDatabaseImporter::class)->import();

    expect($result['imported'])->toBe(4)
        ->and(User::query()->where('db_code', 'factoryv2')->where('nip', 1001)->value('outsource'))->toBe(1)
        ->and(User::query()->where('db_code', 'officev2')->where('nip', 1002)->value('outsource'))->toBe(0)
        ->and(User::query()->where('db_code', 'stiv2')->where('nip', 1003)->value('outsource'))->toBe(1)
        ->and(User::query()->where('db_code', 'baiv2')->where('nip', 1004)->value('outsource'))->toBe(0)
        ->and(User::query()->where('db_code', 'factoryv2')->where('nip', 1001)->value('role'))->toBe(1)
        ->and(User::query()->where('db_code', 'baiv2')->where('nip', 1004)->value('role'))->toBe(1)
        ->and(User::query()->where('db_code', 'factoryv2')->where('nip', 1001)->value('password'))->toBe($password);
});
