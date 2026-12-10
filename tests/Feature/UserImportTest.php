<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.bootstrap_admin.name' => 'Recreated Developer',
        'services.bootstrap_admin.email' => 'admin@example.com',
        'services.bootstrap_admin.password' => 'Developer-password-123!',
        'services.bootstrap_admin.company_name' => 'Factory',
        'services.bootstrap_admin.db_code' => 'factory',
        'services.bootstrap_admin.nip' => 999999,
    ]);
});

test('developer can replace all users from a legacy sql file', function () {
    $developer = User::factory()->create(['role' => 8]);
    $oldUser = User::factory()->create(['email' => 'old@example.com']);
    $oldToken = $oldUser->createToken('old-token')->accessToken;
    $password = Hash::make('Legacy-password-123!');

    $sql = <<<SQL
INSERT INTO `audit_logs` (`id`, `message`)
VALUES (1, 'ignored');

INSERT INTO `users`
(`id`, `name`, `email`, `email_verified_at`, `password`, `company_name`, `db_code`, `id_karyawan`, `id_unik_karyawan`, `role`, `language`, `outsource`, `created_at`, `updated_at`)
VALUES
(1, 'Payroll User', 'payroll-user@example.com', '2026-01-01 00:00:00', '{$password}', 'Payroll Company', 'payroll', 1001, 'old-uuid-1', 3, 'Id', 0, '2026-01-01 00:00:00', '2026-01-02 00:00:00'),
(2, 'Salary User', 'salary-user@example.com', '2026-01-01 00:00:00', '{$password}', 'Office Company', 'salary', 1001, 'old-uuid-2', 3, 'Id', 1, '2026-01-01 00:00:00', '2026-01-02 00:00:00');
SQL;

    $this->actingAs($developer)
        ->post(route('users.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('legacy-users.sql', $sql),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.import.create'));

    $this->assertModelMissing($oldUser);
    $this->assertModelMissing($oldToken);
    $this->assertDatabaseHas('users', [
        'db_code' => 'factory',
        'nip' => 1001,
        'email' => 'payroll-user@example.com',
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('users', [
        'db_code' => 'office',
        'nip' => 1001,
        'email' => 'salary-user@example.com',
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('users', [
        'db_code' => 'factory',
        'nip' => 999999,
        'email' => 'admin@example.com',
        'role' => 8,
    ]);

    expect(Hash::check('Legacy-password-123!', User::where('email', 'payroll-user@example.com')->value('password')))->toBeTrue();
});

test('duplicate nip is imported and shown for manual deletion', function () {
    $developer = User::factory()->create(['role' => 8]);
    $existing = User::factory()->create(['email' => 'existing@example.com']);
    $password = Hash::make('Legacy-password-123!');

    $sql = <<<SQL
INSERT INTO users (`name`, `email`, `password`, `db_code`, `id_karyawan`)
VALUES
('First', 'first@example.com', '{$password}', 'payroll', 1001),
('Duplicate NIP', 'second@example.com', '{$password}', 'factory', 1001);
SQL;

    $this->actingAs($developer)
        ->post(route('users.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('invalid-users.sql', $sql),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.import.create'));

    $this->assertModelMissing($existing);
    expect(User::query()->where('db_code', 'factory')->where('nip', 1001)->count())->toBe(2);

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

    $response = $this->actingAs($admin)
        ->get(route('users.import.create'));

    expect($response->headers->get('Location'))->toBeNull();

    $response
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('UserImportPage', false)
            ->has('duplicates', 1)
            ->where('duplicates.0.nip', 1001)
            ->where('duplicates.0.db_code', 'factory')
            ->has('duplicates.0.users', 2));

    $duplicateId = User::query()
        ->where('db_code', 'factory')
        ->where('nip', 1001)
        ->orderBy('id')
        ->value('id');

    $this->delete(route('users.destroy', $duplicateId))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(User::query()->where('db_code', 'factory')->where('nip', 1001)->count())->toBe(1);
});

test('legacy import reads column order from create table when insert omits columns', function () {
    $developer = User::factory()->create(['role' => 8]);
    $password = Hash::make('Legacy-password-123!');

    $sql = <<<SQL
CREATE TABLE `users` (
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `db_code` varchar(50) NOT NULL,
  `id_karyawan` bigint unsigned NOT NULL,
  PRIMARY KEY (`email`)
);

INSERT INTO `users` VALUES
('Column Order', 'ordered@example.com', '{$password}', 'payroll', 1002);
SQL;

    $this->actingAs($developer)
        ->post(route('users.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('column-order.sql', $sql),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.import.create'));

    $this->assertDatabaseHas('users', [
        'name' => 'Column Order',
        'email' => 'ordered@example.com',
        'db_code' => 'factory',
        'nip' => 1002,
    ]);
});

test('legacy import supports insert without columns using the legacy fallback order', function () {
    $developer = User::factory()->create(['role' => 8]);
    $password = Hash::make('Legacy-password-123!');

    $sql = <<<SQL
INSERT INTO users VALUES
(1, 'Fallback Import', 'fallback@example.com', NULL, '{$password}', 'Factory', 'payroll', 1003, 'old-uuid', 3, 'Id', 0, '2026-01-01 00:00:00', '2026-01-02 00:00:00');
SQL;

    $this->actingAs($developer)
        ->post(route('users.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('fallback-order.sql', $sql),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.import.create'));

    $this->assertDatabaseHas('users', [
        'name' => 'Fallback Import',
        'email' => 'fallback@example.com',
        'db_code' => 'factory',
        'nip' => 1003,
    ]);
});

test('legacy import rejects an email reused across different db codes', function () {
    $developer = User::factory()->create(['role' => 8]);
    $existing = User::factory()->create(['email' => 'keep@example.com']);
    $password = Hash::make('Legacy-password-123!');

    $sql = <<<SQL
INSERT INTO users (`name`, `email`, `password`, `db_code`, `id_karyawan`)
VALUES
('Factory User', 'shared@example.com', '{$password}', 'payroll', 1001),
('Office User', 'SHARED@example.com', '{$password}', 'salary', 1002);
SQL;

    $this->actingAs($developer)
        ->post(route('users.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('duplicate-email.sql', $sql),
        ])
        ->assertSessionHasErrors('file');

    $this->assertModelExists($existing);
    $this->assertDatabaseMissing('users', ['email' => 'shared@example.com']);
});
