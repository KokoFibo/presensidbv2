<?php

namespace App\Actions;

use App\Models\User;
use App\Support\TenantCode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class LegacyUsersDatabaseImporter
{
    /**
     * @return array{imported: int, admin_id: int, admin_email: string, admin_db_code: string, tenants: array<string, int>}
     */
    public function import(): array
    {
        $connection = DB::connection('presensidb');

        if (! Schema::connection('presensidb')->hasTable('users')) {
            throw ValidationException::withMessages([
                'database' => 'Tabel users tidak ditemukan pada database presensidb.',
            ]);
        }

        $sourceRows = $connection->table('users')->orderBy('id')->get();

        if ($sourceRows->isEmpty()) {
            throw ValidationException::withMessages([
                'database' => 'Database presensidb tidak memiliki user untuk diimport.',
            ]);
        }

        $rows = [];
        $seenEmails = [];
        $tenants = [];
        $now = now()->toDateTimeString();

        foreach ($sourceRows as $index => $source) {
            $legacy = (array) $source;
            $name = trim((string) ($legacy['name'] ?? ''));
            $password = (string) ($legacy['password'] ?? '');
            $dbCodeValue = (string) ($legacy['db_code'] ?? '');
            $nip = (int) ($legacy['nip'] ?? $legacy['id_karyawan'] ?? $legacy['id_unik_karyawan'] ?? 0);

            if ($name === '' || $password === '' || $nip < 1) {
                throw ValidationException::withMessages([
                    'database' => 'Baris user ke-'.($index + 1).' tidak memiliki nama, password, atau NIP yang valid.',
                ]);
            }

            if (trim($dbCodeValue) === '') {
                throw ValidationException::withMessages([
                    'database' => 'Baris user ke-'.($index + 1).' tidak memiliki db_code.',
                ]);
            }

            $dbCode = TenantCode::canonical($dbCodeValue);
            $email = trim((string) ($legacy['email'] ?? ''));
            $email = $email === '' ? null : mb_strtolower($email);

            if ($email !== null && isset($seenEmails[$email])) {
                throw ValidationException::withMessages([
                    'database' => 'Duplikat email '.$email.'. Import dibatalkan.',
                ]);
            }

            if ($email !== null) {
                $seenEmails[$email] = true;
            }

            $outsource = (int) ($legacy['outsource'] ?? 0);
            $tenants[$dbCode] = ($tenants[$dbCode] ?? 0) + 1;
            $rows[] = [
                'name' => $name,
                'email' => $email,
                'email_verified_at' => $this->dateValue($legacy['email_verified_at'] ?? null, $now),
                'password' => $password,
                'two_factor_secret' => $legacy['two_factor_secret'] ?? null,
                'two_factor_recovery_codes' => $legacy['two_factor_recovery_codes'] ?? null,
                'two_factor_confirmed_at' => $this->dateValue($legacy['two_factor_confirmed_at'] ?? null),
                'company_name' => filled($legacy['company_name'] ?? null)
                    ? trim((string) $legacy['company_name'])
                    : null,
                'db_code' => $dbCode,
                'nip' => $nip,
                'role' => 1,
                'language' => trim((string) ($legacy['language'] ?? 'Id')) ?: 'Id',
                'outsource' => in_array($outsource, [0, 1], true) ? 1 - $outsource : 1,
                'must_change_password' => (bool) ($legacy['must_change_password'] ?? false),
                'is_active' => (bool) ($legacy['is_active'] ?? true),
                'remember_token' => $legacy['remember_token'] ?? null,
                'created_at' => $this->dateValue($legacy['created_at'] ?? null, $now),
                'updated_at' => $this->dateValue($legacy['updated_at'] ?? null, $now),
            ];
        }

        return DB::transaction(function () use ($rows, $tenants): array {
            DB::table('personal_access_tokens')->delete();
            DB::table('password_reset_tokens')->delete();
            DB::table('sessions')->delete();

            if (Schema::hasTable('passkeys')) {
                DB::table('passkeys')->delete();
            }

            User::withTrashed()->forceDelete();

            foreach (array_chunk($rows, 250) as $chunk) {
                User::query()->insert($chunk);
            }

            $admin = app(EnsureBootstrapAdminUser::class)->ensure();

            return [
                'imported' => count($rows),
                'admin_id' => $admin->id,
                'admin_email' => (string) $admin->email,
                'admin_db_code' => (string) $admin->db_code,
                'tenants' => $tenants,
            ];
        });
    }

    private function dateValue(mixed $value, ?string $fallback = null): ?string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        try {
            return CarbonImmutable::parse((string) $value)->toDateTimeString();
        } catch (Throwable) {
            return $fallback;
        }
    }
}
