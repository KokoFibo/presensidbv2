<?php

namespace App\Support;

use App\Models\EmployeeMigrationReservation;
use App\Models\PayrollApiSource;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeMigrationService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function preflight(array $data): array
    {
        $sourceCode = TenantCode::canonical((string) $data['source_db_code']);
        $targetCode = TenantCode::canonical((string) $data['target_db_code']);
        $this->assertTenantCodes($sourceCode, $targetCode);

        $user = $this->findSourceUser($sourceCode, (int) $data['source_nip'], (string) $data['email']);
        $blockers = [];

        if ($user === null) {
            $blockers[] = 'Akun Presensi sumber tidak ditemukan atau tidak unik.';
        } else {
            if ($user->trashed() || ! $user->is_active) {
                $blockers[] = 'Akun Presensi sumber tidak aktif.';
            }

            if ((int) $user->role !== User::ROLE_EMPLOYEE) {
                $blockers[] = 'Akun Presensi masih memiliki role supervisor, manager, atau developer.';
            }

            if (! $this->emailAvailable((string) $user->email, $user->id)) {
                $blockers[] = 'Email digunakan user Presensi lain.';
            }
        }

        $targetNip = (int) ($data['target_nip'] ?? 0);

        if ($targetNip < 1) {
            $blockers[] = 'NIP tujuan belum tersedia.';
        } elseif ($this->targetNipOccupied($targetCode, $targetNip, $user?->id)) {
            $blockers[] = 'NIP tujuan sudah digunakan akun Presensi lain.';
        }

        if (! PayrollApiSource::query()->where('tenant_code', $targetCode)->where('is_active', true)->exists()) {
            $blockers[] = 'Sumber API payroll tenant tujuan belum aktif.';
        }

        $reservation = EmployeeMigrationReservation::query()
            ->where('operation_id', (string) $data['operation_id'])
            ->first();

        if (
            $user !== null
            && EmployeeMigrationReservation::query()
                ->where('user_id', $user->id)
                ->whereIn('status', ['prepared', 'committed'])
                ->when($reservation !== null, fn ($query) => $query->where('id', '!=', $reservation->id))
                ->exists()
        ) {
            $blockers[] = 'User masih memiliki reservasi migrasi lain yang aktif.';
        }

        return [
            'eligible' => $blockers === [],
            'blockers' => array_values(array_unique($blockers)),
            'user_id' => $user?->id,
            'snapshot_hash' => $user === null ? null : $this->snapshotHash($user),
            'source_db_code' => $sourceCode,
            'target_db_code' => $targetCode,
            'source_nip' => (int) $data['source_nip'],
            'target_nip' => $targetNip,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepare(array $data): array
    {
        $operationId = trim((string) $data['operation_id']);

        return DB::transaction(function () use ($data, $operationId): array {
            $existing = EmployeeMigrationReservation::query()
                ->where('operation_id', $operationId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->status === 'committed') {
                    return $this->reservationPayload($existing, true);
                }

                if ($existing->status !== 'prepared') {
                    throw ValidationException::withMessages([
                        'operation_id' => 'Operation ID sudah digunakan oleh migrasi yang tidak aktif.',
                    ]);
                }

                return $this->reservationPayload($existing, true);
            }

            $preflight = $this->preflight($data);

            if (! $preflight['eligible']) {
                throw ValidationException::withMessages([
                    'migration' => implode(' ', $preflight['blockers']),
                ]);
            }

            $user = User::query()->lockForUpdate()->findOrFail($preflight['user_id']);
            $sourceCode = $preflight['source_db_code'];
            $targetCode = $preflight['target_db_code'];
            $targetNip = (int) $data['target_nip'];
            $reservationKey = $targetCode.':'.$targetNip;

            if (
                EmployeeMigrationReservation::query()
                    ->where('target_reservation_key', $reservationKey)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'target_nip' => 'NIP tujuan sedang direservasi oleh operasi lain.',
                ]);
            }

            $previous = $this->snapshot($user);
            $target = [
                'name' => trim((string) $data['name']),
                'email' => Str::lower(trim((string) $data['email'])),
                'company_name' => filled($data['company_name'] ?? null)
                    ? trim((string) $data['company_name'])
                    : null,
                'outsource' => (int) $data['outsource'],
                'role' => User::ROLE_EMPLOYEE,
            ];

            $reservation = EmployeeMigrationReservation::query()->create([
                'operation_id' => $operationId,
                'user_id' => $user->id,
                'source_db_code' => $sourceCode,
                'target_db_code' => $targetCode,
                'source_nip' => (int) $user->nip,
                'target_nip' => $targetNip,
                'target_reservation_key' => $reservationKey,
                'snapshot_hash' => $this->snapshotHash($user),
                'previous_payload' => $previous,
                'target_payload' => $target,
                'status' => 'prepared',
            ]);

            return $this->reservationPayload($reservation, false);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function commit(string $operationId): array
    {
        return DB::transaction(function () use ($operationId): array {
            $reservation = EmployeeMigrationReservation::query()
                ->where('operation_id', $operationId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reservation->status === 'committed') {
                return $this->reservationPayload($reservation, true);
            }

            if ($reservation->status !== 'prepared') {
                throw ValidationException::withMessages([
                    'operation_id' => 'Reservasi tidak berada pada status prepared.',
                ]);
            }

            $user = User::query()->lockForUpdate()->findOrFail($reservation->user_id);

            if ($this->snapshotHash($user) !== $reservation->snapshot_hash) {
                throw ValidationException::withMessages([
                    'user' => 'Data user berubah setelah preflight. Ulangi migrasi.',
                ]);
            }

            $target = (array) $reservation->target_payload;
            $user->forceFill([
                'db_code' => $reservation->target_db_code,
                'nip' => (int) $reservation->target_nip,
                'name' => $target['name'],
                'email' => $target['email'],
                'company_name' => $target['company_name'] ?? null,
                'outsource' => (int) $target['outsource'],
                'role' => User::ROLE_EMPLOYEE,
                'deletion_operation_id' => null,
                'purge_after_at' => null,
            ])->save();

            $this->revokeAuthentication($user);
            $reservation->forceFill([
                'status' => 'committed',
                'committed_hash' => $this->snapshotHash($user->refresh()),
                'committed_at' => now(),
            ])->save();

            return $this->reservationPayload($reservation, true);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(string $operationId): array
    {
        return DB::transaction(function () use ($operationId): array {
            $reservation = EmployeeMigrationReservation::query()
                ->where('operation_id', $operationId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reservation->status === 'committed') {
                throw ValidationException::withMessages([
                    'operation_id' => 'Migrasi yang sudah commit harus dibatalkan melalui proses rollback.',
                ]);
            }

            if ($reservation->status === 'prepared') {
                $reservation->forceFill([
                    'status' => 'cancelled',
                    'target_reservation_key' => null,
                    'cancelled_at' => now(),
                ])->save();
            }

            return $this->reservationPayload($reservation, true);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function rollback(string $operationId, string $expectedCommittedHash): array
    {
        return DB::transaction(function () use ($operationId, $expectedCommittedHash): array {
            $reservation = EmployeeMigrationReservation::query()
                ->where('operation_id', $operationId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reservation->status === 'rolled_back') {
                return $this->reservationPayload($reservation, true);
            }

            if ($reservation->status !== 'committed') {
                throw ValidationException::withMessages([
                    'operation_id' => 'Reservasi belum berada pada status committed.',
                ]);
            }

            $user = User::query()->lockForUpdate()->findOrFail($reservation->user_id);
            $currentHash = $this->snapshotHash($user);

            if ($currentHash !== $reservation->committed_hash || $currentHash !== $expectedCommittedHash) {
                throw ValidationException::withMessages([
                    'user' => 'Akun Presensi berubah setelah migrasi. Rollback otomatis tidak diizinkan.',
                ]);
            }

            $previous = (array) $reservation->previous_payload;
            $user->forceFill([
                'db_code' => $previous['db_code'],
                'nip' => (int) $previous['nip'],
                'name' => $previous['name'],
                'email' => $previous['email'],
                'company_name' => $previous['company_name'] ?? null,
                'outsource' => (int) $previous['outsource'],
                'role' => User::ROLE_EMPLOYEE,
            ])->save();

            $this->revokeAuthentication($user);
            $reservation->forceFill([
                'status' => 'rolled_back',
                'target_reservation_key' => null,
                'rolled_back_at' => now(),
            ])->save();

            return $this->reservationPayload($reservation, true);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function status(string $operationId): array
    {
        $reservation = EmployeeMigrationReservation::query()
            ->where('operation_id', $operationId)
            ->firstOrFail();

        return $this->reservationPayload($reservation);
    }

    private function findSourceUser(string $sourceCode, int $sourceNip, string $email): ?User
    {
        $candidates = User::withTrashed()
            ->where('db_code', $sourceCode)
            ->where('nip', $sourceNip)
            ->get();

        if ($candidates->count() !== 1) {
            return null;
        }

        $user = $candidates->first();
        $emails = array_filter([
            Str::lower(trim($email)),
            Str::lower(trim((string) $user->email)),
        ]);

        return in_array(Str::lower(trim((string) $user->email)), $emails, true) ? $user : null;
    }

    private function emailAvailable(string $email, int $exceptUserId): bool
    {
        $normalized = Str::lower(trim($email));

        return ! User::withTrashed()
            ->where('id', '!=', $exceptUserId)
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->exists();
    }

    private function targetNipOccupied(string $targetCode, int $targetNip, ?int $exceptUserId): bool
    {
        return User::withTrashed()
            ->where('db_code', $targetCode)
            ->where('nip', $targetNip)
            ->when($exceptUserId !== null, fn ($query) => $query->where('id', '!=', $exceptUserId))
            ->exists();
    }

    private function assertTenantCodes(string $sourceCode, string $targetCode): void
    {
        if (! in_array($sourceCode, TenantCode::all(), true) || ! in_array($targetCode, TenantCode::all(), true)) {
            throw ValidationException::withMessages([
                'db_code' => 'Tenant code tidak dikenali.',
            ]);
        }

        if ($sourceCode === $targetCode) {
            throw ValidationException::withMessages([
                'target_db_code' => 'Tenant tujuan harus berbeda dari tenant sumber.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        return [
            'db_code' => $user->db_code,
            'nip' => (int) $user->nip,
            'name' => $user->name,
            'email' => $user->email,
            'company_name' => $user->company_name,
            'outsource' => (int) $user->outsource,
            'role' => (int) $user->role,
            'is_active' => (bool) $user->is_active,
        ];
    }

    private function snapshotHash(User $user): string
    {
        return hash('sha256', json_encode($this->snapshot($user), JSON_THROW_ON_ERROR));
    }

    private function revokeAuthentication(User $user): void
    {
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        foreach (array_filter([$user->email]) as $email) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        }

        if (Schema::hasTable('developer_employee_contexts')) {
            DB::table('developer_employee_contexts')->where('employee_user_id', $user->id)->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function reservationPayload(EmployeeMigrationReservation $reservation, bool $idempotent = false): array
    {
        return [
            'operation_id' => $reservation->operation_id,
            'status' => $reservation->status,
            'idempotent' => $idempotent,
            'user_id' => $reservation->user_id,
            'source_db_code' => $reservation->source_db_code,
            'target_db_code' => $reservation->target_db_code,
            'source_nip' => $reservation->source_nip,
            'target_nip' => $reservation->target_nip,
            'committed_hash' => $reservation->committed_hash,
        ];
    }
}
