<?php

use App\Models\User;
use App\Models\PayrollApiSource;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Laravel\Sanctum\PersonalAccessToken;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('user management API requires an authenticated token', function () {
    $this->postJson('/api/reset-password', [])->assertUnauthorized();
});

test('non-developer sanctum token cannot manage users', function () {
    $employee = User::factory()->create(['role' => 1]);

    Sanctum::actingAs($employee, ['api']);

    $this->postJson('/api/reset-password', [])->assertForbidden();
});

test('temporary password login can only change the password first', function () {
    config([
        'services.attendance_api.secret' => 'attendance-secret',
        'services.attendance_api.ttl_minutes' => 10,
    ]);
    PayrollApiSource::query()->create([
        'id' => '11111111-1111-4111-8111-111111111111',
        'payroll_company_code' => 'factory',
        'display_name' => 'Factory',
        'base_url' => 'https://payroll.test',
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'db_code' => 'factory',
        'email' => 'temp@example.com',
        'password' => 'Temporary-password-123!',
        'must_change_password' => true,
        'is_active' => true,
    ]);

    $login = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'Temporary-password-123!',
    ])->assertOk()
        ->assertJsonPath('must_change_password', true);

    $temporaryToken = $login->json('token');

    $this->withToken($temporaryToken)
        ->postJson('/api/reset-password', [])->assertForbidden();

    $changed = $this->withToken($temporaryToken)
        ->postJson('/api/change-password', [
            'current_password' => 'Temporary-password-123!',
            'password' => 'Permanent-password-456!',
            'password_confirmation' => 'Permanent-password-456!',
        ])->assertOk();

    $newToken = (string) $changed->json('token');
    $tokenModel = PersonalAccessToken::findToken($newToken);

    expect($newToken)->not->toBe('')
        ->and($tokenModel?->can('api'))->toBeTrue();

    $this->withToken($newToken)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('must_change_password', false);
});

test('user synchronization endpoint is not available', function () {
    $this->post('/sync-users')->assertNotFound();
});

test('pwa manifest is not available', function () {
    $this->get('/favicon/site.webmanifest')->assertNotFound();
});

test('web responses cannot be indexed by search engines or ai crawlers', function () {
    $this->get('/login')
        ->assertOk()
        ->assertHeader(
            'X-Robots-Tag',
            'noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, noai, noimageai',
        )
        ->assertSee('name="robots"', false)
        ->assertSee('noai, noimageai', false);

    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)
        ->toContain("User-agent: *\nDisallow: /")
        ->toContain("User-agent: GPTBot\nDisallow: /")
        ->toContain("User-agent: ClaudeBot\nDisallow: /")
        ->toContain("User-agent: CCBot\nDisallow: /");
});

test('password reset API does not return the new password', function () {
    $user = User::factory()->create([
        'email' => 'reset@example.com',
        'nip' => 601,
    ]);

    Sanctum::actingAs($user, ['api']);

    $response = $this->postJson('/api/reset-password', [
        'db_code' => $user->db_code,
        'email' => $user->email,
        'nip' => $user->nip,
        'password' => 'Strong-password-123!',
    ])->assertOk();

    expect($response->json())->not->toHaveKey('password');
    expect(Hash::check('Strong-password-123!', $user->refresh()->password))->toBeTrue();
});
