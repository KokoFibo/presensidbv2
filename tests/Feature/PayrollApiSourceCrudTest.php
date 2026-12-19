<?php

use App\Models\PayrollApiSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Ramsey\Uuid\Uuid;

uses(RefreshDatabase::class);

test('developer can create and update a payroll api source', function () {
    $developer = User::factory()->create(['role' => 8]);

    $this->actingAs($developer)
        ->post(route('payroll-sources.store'), [
            'tenant_code' => 'BAI',
            'display_name' => 'BAI',
            'base_url' => 'https://payroll-bai.test/',
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $source = PayrollApiSource::query()->where('tenant_code', 'baiv2')->firstOrFail();
    expect($source->base_url)->toBe('https://payroll-bai.test')
        ->and($source->id)->toBe(Uuid::uuid5(Uuid::NAMESPACE_URL, 'presensi-api:baiv2')->toString());

    $this->actingAs($developer)
        ->put(route('payroll-sources.update', $source), [
            'tenant_code' => 'OFFICE',
            'display_name' => 'Office V2',
            'base_url' => 'https://api-bai.test',
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $updated = PayrollApiSource::query()->where('tenant_code', 'officev2')->firstOrFail();
    expect($updated)
        ->display_name->toBe('Office V2')
        ->is_active->toBeFalse()
        ->id->toBe(Uuid::uuid5(Uuid::NAMESPACE_URL, 'presensi-api:officev2')->toString());
});

test('payroll source index lists mappings with their user counts', function () {
    $developer = User::factory()->create([
        'role' => 8,
        'db_code' => 'developer',
    ]);
    PayrollApiSource::query()->create([
        'id' => fake()->uuid(),
        'tenant_code' => 'factory',
        'display_name' => 'Factory',
        'base_url' => 'https://payroll-factory.test',
        'is_active' => true,
    ]);
    User::factory()->create(['db_code' => 'factory']);

    $this->actingAs($developer)
        ->get(route('payroll-sources.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('PayrollSourcesPage', false)
            ->has('sources', 1)
            ->where('sources.0.tenant_code', 'factory')
            ->where('sources.0.user_count', 1));
});

test('a payroll source used by users cannot be deleted', function () {
    $developer = User::factory()->create(['role' => 8]);
    $source = PayrollApiSource::query()->create([
        'id' => fake()->uuid(),
        'tenant_code' => 'factory',
        'display_name' => 'Factory',
        'base_url' => 'https://payroll-factory.test',
        'is_active' => true,
    ]);
    User::factory()->create(['db_code' => 'factory']);

    $this->actingAs($developer)
        ->delete(route('payroll-sources.destroy', $source))
        ->assertSessionHasErrors('source');

    $this->assertModelExists($source);
});
