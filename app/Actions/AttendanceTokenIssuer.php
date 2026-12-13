<?php

namespace App\Actions;

use App\Models\PayrollApiSource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttendanceTokenIssuer
{
    /**
     * @return array{url: string, token: string, expires_at: string}
     */
    public function issue(User $user): array
    {
        $source = PayrollApiSource::query()
            ->where('payroll_company_code', $user->db_code)
            ->where('is_active', true)
            ->first();

        if ($source === null) {
            throw ValidationException::withMessages([
                'attendance' => 'Sumber API attendance untuk company user belum tersedia.',
            ]);
        }

        $secret = trim((string) config('services.attendance_api.secret', ''));

        if ($secret === '') {
            throw new RuntimeException('ATTENDANCE_SHARED_SECRET belum dikonfigurasi.');
        }

        $expiresAt = CarbonImmutable::now()->addMinutes(
            max(1, (int) config('services.attendance_api.ttl_minutes', 10)),
        );
        $payload = $this->base64UrlEncode(json_encode([
            'v' => 1,
            'source' => $source->id,
            'db_code' => $user->db_code,
            'nip' => $user->nip,
            'user_id' => $user->id,
            'role' => (int) $user->role,
            'outsource' => (int) $user->outsource,
            'exp' => $expiresAt->getTimestamp(),
        ], JSON_THROW_ON_ERROR));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $payload, $secret, true));

        return [
            'url' => rtrim($source->base_url, '/').'/api/v1/presensi/'.$source->id.'/attendance',
            'token' => $payload.'.'.$signature,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
