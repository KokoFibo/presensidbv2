<?php

namespace App\Actions;

use App\Models\User;
use App\Support\TenantCode;
use RuntimeException;

class EnsureBootstrapAdminUser
{
    public function ensure(?int $preferredId = null): User
    {
        $email = trim((string) config('services.bootstrap_admin.email', ''));
        $password = (string) config('services.bootstrap_admin.password', '');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($password) < 12) {
            throw new RuntimeException('ADMIN_EMAIL harus valid dan ADMIN_PASSWORD minimal 12 karakter.');
        }

        $configuredDbCode = trim((string) config('services.bootstrap_admin.db_code', ''));
        $dbCode = $configuredDbCode === '' ? '' : TenantCode::canonical($configuredDbCode);
        $normalizedEmail = mb_strtolower($email);
        $nip = (int) config('services.bootstrap_admin.nip', 0);
        $nipUsedByAnotherUser = $dbCode !== ''
            && $nip > 0
            && User::query()
                ->where('db_code', $dbCode)
                ->where('nip', $nip)
                ->where(fn ($query) => $query
                    ->whereNull('email')
                    ->orWhereRaw('LOWER(email) <> ?', [$normalizedEmail]))
                ->exists();

        if ($nipUsedByAnotherUser) {
            $nip = ((int) User::query()->where('db_code', $dbCode)->max('nip')) + 1;
        }

        $attributes = [
            'name' => (string) config('services.bootstrap_admin.name', 'Developer'),
            'email' => $normalizedEmail,
            'password' => $password,
            'email_verified_at' => now(),
            'company_name' => $dbCode === '' ? null : config('services.bootstrap_admin.company_name'),
            'db_code' => $dbCode === '' ? null : $dbCode,
            'role' => 8,
            'language' => 'Id',
            'nip' => $dbCode === '' || $nip < 1 ? null : $nip,
            'outsource' => 0,
            'must_change_password' => false,
            'is_active' => true,
        ];
        $existing = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($existing !== null) {
            if ($preferredId !== null && $existing->id !== $preferredId && ! User::query()->whereKey($preferredId)->exists()) {
                $existing->tokens()->delete();
                $existing->forceDelete();
                $existing = null;
            } else {
                $existing->update($attributes);

                return $existing->refresh();
            }
        }

        if ($preferredId !== null && ! User::query()->whereKey($preferredId)->exists()) {
            $attributes['id'] = $preferredId;
        }

        return User::query()->create($attributes);
    }
}
