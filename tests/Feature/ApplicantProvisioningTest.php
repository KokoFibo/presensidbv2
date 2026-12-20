<?php

use App\Actions\ApplicantAcceptedMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.presensi_internal.token' => 'service-token']);
});

function applicantProvisioningPayload(array $overrides = []): array
{
    return [
        'operation_id' => 'acceptance-1',
        'db_code' => 'factory',
        'nip' => 9001,
        'name' => 'Accepted Applicant',
        'email' => 'accepted@example.com',
        'company_name' => 'Yifang Factory',
        'role' => 3,
        'language' => 'Id',
        'outsource' => 0,
        ...$overrides,
    ];
}

test('accepted applicant provisioning creates an active temporary account and sends email', function () {
    Mail::fake();

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/applicant-provisioning', applicantProvisioningPayload())
        ->assertOk()
        ->assertJsonPath('email', 'accepted@example.com')
        ->assertJsonPath('nip', 9001)
        ->assertJsonPath('account_created', true)
        ->assertJsonPath('email_sent', true);

    $user = User::query()->where('email', 'accepted@example.com')->firstOrFail();

    expect($user)
        ->db_code->toBe('factory')
        ->nip->toBe(9001)
        ->role->toBe(1)
        ->must_change_password->toBeTrue()
        ->is_active->toBeTrue()
        ->provisioning_operation_id->toBe('acceptance-1');
    $sentMail = null;
    Mail::assertSent(ApplicantAcceptedMail::class, function (ApplicantAcceptedMail $mail) use (&$sentMail): bool {
        $sentMail = $mail;
        $html = $mail->render();

        return $mail->envelope()->subject === 'Selamat Bergabung di Yifang Factory– Informasi Akun Presensi V2'
            && str_contains($html, 'Selamat Bergabung di Yifang Factory!')
            && str_contains($html, 'Informasi Akun')
            && str_contains($html, 'Password sementara')
            && str_contains($html, 'https://presensiv2.yifang.co.id')
            && str_contains($html, 'Segera ganti password sementara setelah berhasil login untuk pertama kali.')
            && str_contains($html, 'Tim HR &amp; Payroll')
            && str_contains($html, '#2563eb')
            && ! str_contains($html, '#C42A27')
            && ! str_contains($html, 'DB code');
    });

    expect($sentMail)->toBeInstanceOf(ApplicantAcceptedMail::class);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => $sentMail->temporaryPassword,
    ])
        ->assertOk()
        ->assertJsonPath('must_change_password', true)
        ->assertJsonPath('attendance', null);
});

test('applicant provisioning forces role one even when payload sends another role', function () {
    Mail::fake();

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/applicant-provisioning', applicantProvisioningPayload([
            'role' => 4,
        ]))
        ->assertOk();

    expect(User::query()->where('email', 'accepted@example.com')->value('role'))->toBe(1);
});

test('applicant provisioning corrects an existing account role to one', function () {
    Mail::fake();
    $user = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 9003,
        'email' => 'existing@example.com',
        'role' => 3,
        'is_active' => true,
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/applicant-provisioning', applicantProvisioningPayload([
            'operation_id' => 'acceptance-existing',
            'nip' => 9003,
            'email' => 'existing@example.com',
            'allow_existing_account' => true,
        ]))
        ->assertOk()
        ->assertJsonPath('account_created', false);

    expect($user->refresh())
        ->role->toBe(1)
        ->is_active->toBeTrue();
});

test('accepted applicant provisioning rolls back when email delivery fails', function () {
    config(['mail.default' => 'missing-mailer']);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/applicant-provisioning', applicantProvisioningPayload())
        ->assertUnprocessable()
        ->assertJsonPath('rolled_back', true);

    $this->assertDatabaseMissing('users', ['email' => 'accepted@example.com']);
});

test('applicant provisioning rejects duplicate email and nip', function () {
    User::factory()->create([
        'db_code' => 'office',
        'nip' => 5001,
        'email' => 'used@example.com',
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/applicant-provisioning', applicantProvisioningPayload([
            'email' => 'used@example.com',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    User::factory()->create([
        'db_code' => 'factory',
        'nip' => 9001,
        'email' => 'nip-owner@example.com',
    ]);

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/applicant-provisioning', applicantProvisioningPayload([
            'operation_id' => 'acceptance-2',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nip');
});

test('removing a provisioned applicant permanently deletes the account', function () {
    $user = User::factory()->create([
        'db_code' => 'factory',
        'nip' => 9002,
        'email' => 'remove-me@example.com',
        'provisioning_operation_id' => 'acceptance-remove',
    ]);
    $token = $user->createToken('applicant-session')->accessToken;

    $this->withHeader('X-Presensi-Service-Token', 'service-token')
        ->postJson('/api/v1/internal/applicant-provisioning/remove', [
            'operation_id' => 'acceptance-remove',
            'db_code' => 'factory',
            'nip' => 9002,
            'user_id' => $user->id,
        ])
        ->assertOk()
        ->assertJsonPath('user_found', true);

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertModelMissing($token);
});
